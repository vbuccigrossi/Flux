<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\GitLink;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class GitController extends Controller
{
    /**
     * Store a manually added git link
     */
    public function store(Request $request, Ticket $ticket)
    {
        // Verify user has access to this ticket's project
        if (!$ticket->project->team->isMember(auth()->user())) {
            abort(403, 'You do not have access to this project.');
        }

        $validated = $request->validate([
            'url' => 'required|url',
            'type' => 'required|in:pr,commit',
        ]);

        // Parse URL to extract provider and external_id
        $parsedData = $this->parseGitUrl($validated['url']);

        if (!$parsedData) {
            return back()->withErrors(['url' => 'Invalid Git URL format']);
        }

        // Create git link
        $gitLink = $ticket->gitLinks()->create([
            'type' => $validated['type'],
            'provider' => $parsedData['provider'],
            'external_id' => $parsedData['external_id'],
            'url' => $validated['url'],
            'metadata' => [
                'manually_added' => true,
                'added_by' => auth()->id(),
            ],
        ]);

        return back();
    }

    /**
     * Remove a git link
     */
    public function destroy(Ticket $ticket, GitLink $gitLink)
    {
        // Verify user has access
        if (!$ticket->project->team->isMember(auth()->user())) {
            abort(403, 'You do not have access to this project.');
        }

        // Verify git link belongs to this ticket
        if ($gitLink->ticket_id !== $ticket->id) {
            abort(404, 'Git link not found for this ticket.');
        }

        $gitLink->delete();

        return back();
    }

    /**
     * Webhook endpoint for GitHub
     */
    public function githubWebhook(Request $request)
    {
        // Verify webhook signature (if secret is configured)
        $secret = env('GITHUB_WEBHOOK_SECRET');
        if ($secret) {
            $signature = $request->header('X-Hub-Signature-256');
            $payload = $request->getContent();
            $expectedSignature = 'sha256=' . hash_hmac('sha256', $payload, $secret);

            if (!hash_equals($expectedSignature, $signature ?? '')) {
                Log::warning('Invalid GitHub webhook signature');
                return response()->json(['error' => 'Invalid signature'], 403);
            }
        }

        $event = $request->header('X-GitHub-Event');

        try {
            switch ($event) {
                case 'pull_request':
                    $this->handlePullRequestEvent($request->all());
                    break;
                case 'push':
                    $this->handlePushEvent($request->all());
                    break;
                default:
                    Log::info('Unhandled GitHub event: ' . $event);
            }

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            Log::error('GitHub webhook processing failed', [
                'event' => $event,
                'error' => $e->getMessage(),
            ]);
            return response()->json(['error' => 'Processing failed'], 500);
        }
    }

    /**
     * Handle pull request events
     */
    protected function handlePullRequestEvent(array $payload)
    {
        $action = $payload['action'] ?? null;
        $pr = $payload['pull_request'] ?? [];

        // Extract ticket keys from PR title, branch, or body
        $ticketKeys = $this->extractTicketKeys(
            $pr['title'] . ' ' . $pr['head']['ref'] . ' ' . $pr['body']
        );

        if (empty($ticketKeys)) {
            Log::info('No ticket keys found in PR', ['pr_number' => $pr['number']]);
            return;
        }

        foreach ($ticketKeys as $ticketKey) {
            $ticket = $this->findTicketByKey($ticketKey);

            if (!$ticket) {
                Log::info('Ticket not found for key: ' . $ticketKey);
                continue;
            }

            // Determine PR status
            $status = $pr['state']; // open, closed
            if ($pr['merged_at']) {
                $status = 'merged';
            }

            // Create or update git link
            $gitLink = GitLink::updateOrCreate(
                [
                    'ticket_id' => $ticket->id,
                    'type' => 'pr',
                    'provider' => 'github',
                    'external_id' => (string) $pr['number'],
                ],
                [
                    'url' => $pr['html_url'],
                    'metadata' => [
                        'title' => $pr['title'],
                        'status' => $status,
                        'author' => $pr['user']['login'] ?? null,
                        'updated_at' => $pr['updated_at'] ?? now(),
                    ],
                ]
            );

            Log::info('PR linked to ticket', [
                'ticket_id' => $ticket->id,
                'pr_number' => $pr['number'],
                'status' => $status,
            ]);
        }
    }

    /**
     * Handle push events (for commits)
     */
    protected function handlePushEvent(array $payload)
    {
        $commits = $payload['commits'] ?? [];

        foreach ($commits as $commit) {
            $ticketKeys = $this->extractTicketKeys($commit['message']);

            if (empty($ticketKeys)) {
                continue;
            }

            foreach ($ticketKeys as $ticketKey) {
                $ticket = $this->findTicketByKey($ticketKey);

                if (!$ticket) {
                    continue;
                }

                // Create git link for commit
                GitLink::updateOrCreate(
                    [
                        'ticket_id' => $ticket->id,
                        'type' => 'commit',
                        'provider' => 'github',
                        'external_id' => $commit['id'],
                    ],
                    [
                        'url' => $commit['url'],
                        'metadata' => [
                            'message' => $commit['message'],
                            'author' => $commit['author']['name'] ?? null,
                            'timestamp' => $commit['timestamp'] ?? now(),
                        ],
                    ]
                );
            }
        }
    }

    /**
     * Extract ticket keys from text (e.g., FT-123)
     */
    protected function extractTicketKeys(string $text): array
    {
        preg_match_all('/\b([A-Z]{2,5})-(\d+)\b/', $text, $matches);

        return array_unique(array_map(function ($key, $num) {
            return $key . '-' . $num;
        }, $matches[1], $matches[2]));
    }

    /**
     * Find ticket by display key (e.g., FT-123)
     */
    protected function findTicketByKey(string $ticketKey): ?Ticket
    {
        [$projectKey, $ticketId] = explode('-', $ticketKey);

        return Ticket::whereHas('project', function ($query) use ($projectKey) {
            $query->where('key', strtoupper($projectKey));
        })->where('id', $ticketId)->first();
    }

    /**
     * Parse Git URL to extract provider and external_id
     */
    protected function parseGitUrl(string $url): ?array
    {
        // GitHub PR: https://github.com/owner/repo/pull/123
        if (preg_match('#github\.com/[\w-]+/[\w-]+/pull/(\d+)#', $url, $matches)) {
            return ['provider' => 'github', 'external_id' => $matches[1]];
        }

        // GitHub commit: https://github.com/owner/repo/commit/abc123...
        if (preg_match('#github\.com/[\w-]+/[\w-]+/commit/([a-f0-9]{7,40})#', $url, $matches)) {
            return ['provider' => 'github', 'external_id' => $matches[1]];
        }

        // GitLab MR: https://gitlab.com/owner/repo/-/merge_requests/123
        if (preg_match('#gitlab\.com/[\w-]+/[\w-]+/-/merge_requests/(\d+)#', $url, $matches)) {
            return ['provider' => 'gitlab', 'external_id' => $matches[1]];
        }

        return null;
    }
}

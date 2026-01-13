<?php

namespace App\Services;

use App\Models\AutomationRule;
use App\Models\Ticket;
use App\Models\Column;
use App\Models\User;
use App\Models\ActivityLog;
use Illuminate\Support\Facades\Log;

class AutomationService
{
    /**
     * Execute automation rules for a specific event
     */
    public function executeForEvent(string $triggerType, Ticket $ticket, array $context = [])
    {
        // Get active rules for this project and trigger type
        $rules = AutomationRule::where('project_id', $ticket->project_id)
            ->active()
            ->byTrigger($triggerType)
            ->get();

        foreach ($rules as $rule) {
            try {
                $this->evaluateAndExecute($rule, $ticket, $context);
            } catch (\Exception $e) {
                Log::error('Automation rule execution failed', [
                    'rule_id' => $rule->id,
                    'ticket_id' => $ticket->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Evaluate conditions and execute actions for a single rule
     */
    protected function evaluateAndExecute(AutomationRule $rule, Ticket $ticket, array $context)
    {
        // Evaluate trigger conditions
        if (!$this->evaluateTrigger($rule, $ticket, $context)) {
            return;
        }

        // Execute all actions
        $executedActions = [];
        foreach ($rule->actions_config as $action) {
            $result = $this->executeAction($action, $ticket);
            if ($result) {
                $executedActions[] = $action['action'];
            }
        }

        // Log automation execution
        if (!empty($executedActions)) {
            ActivityLog::create([
                'user_id' => null, // System action
                'ticket_id' => $ticket->id,
                'entity_type' => 'ticket',
                'entity_id' => $ticket->id,
                'action' => 'automation_executed',
                'data' => [
                    'rule_id' => $rule->id,
                    'rule_name' => $rule->name,
                    'actions' => $executedActions,
                ],
                'created_at' => now(),
            ]);
        }
    }

    /**
     * Evaluate if trigger conditions are met
     */
    protected function evaluateTrigger(AutomationRule $rule, Ticket $ticket, array $context): bool
    {
        $config = $rule->trigger_config ?? [];

        switch ($rule->trigger_type) {
            case 'ticket_moved':
                // Check if moved to specific column
                if (isset($config['to_column_id'])) {
                    if ($ticket->column_id != $config['to_column_id']) {
                        return false;
                    }
                }
                // Check if moved from specific column
                if (isset($config['from_column_id']) && isset($context['old_column_id'])) {
                    if ($context['old_column_id'] != $config['from_column_id']) {
                        return false;
                    }
                }
                return true;

            case 'ticket_created':
                // Check if ticket type matches (optional filter)
                if (isset($config['ticket_type'])) {
                    return $ticket->type === $config['ticket_type'];
                }
                return true;

            case 'ticket_assigned':
                // Check if assigned to specific user (optional filter)
                if (isset($config['user_id'])) {
                    return $ticket->assignee_id === $config['user_id'];
                }
                return true;

            default:
                return false;
        }
    }

    /**
     * Execute a single action
     */
    protected function executeAction(array $action, Ticket $ticket): bool
    {
        try {
            switch ($action['action']) {
                case 'set_priority':
                    $ticket->update(['priority' => $action['value']]);
                    return true;

                case 'set_assignee':
                    $ticket->update(['assignee_id' => $action['value']]);
                    return true;

                case 'move_to_column':
                    $column = Column::find($action['value']);
                    if ($column && $column->board->project_id === $ticket->project_id) {
                        $ticket->update([
                            'column_id' => $column->id,
                            'board_id' => $column->board_id,
                        ]);
                        return true;
                    }
                    return false;

                case 'add_comment':
                    $ticket->comments()->create([
                        'user_id' => null, // System comment
                        'body' => '[AUTOMATION] ' . $action['value'],
                    ]);
                    return true;

                case 'set_status':
                    $ticket->update(['status' => $action['value']]);
                    return true;

                default:
                    return false;
            }
        } catch (\Exception $e) {
            Log::error('Action execution failed', [
                'action' => $action['action'],
                'ticket_id' => $ticket->id,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }
}

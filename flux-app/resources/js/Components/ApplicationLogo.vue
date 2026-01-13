<template>
    <svg viewBox="0 0 200 60" xmlns="http://www.w3.org/2000/svg">
        <!-- Cyberpunk FLUX Logo - Back to the Future meets 3050 -->
        <defs>
            <!-- Neon glow effect -->
            <filter id="neon-glow">
                <feGaussianBlur stdDeviation="2" result="coloredBlur"/>
                <feMerge>
                    <feMergeNode in="coloredBlur"/>
                    <feMergeNode in="SourceGraphic"/>
                </feMerge>
            </filter>

            <!-- Cyberpunk gradient -->
            <linearGradient id="cyber-gradient" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" style="stop-color:#00ffff;stop-opacity:1" />
                <stop offset="50%" style="stop-color:#0099ff;stop-opacity:1" />
                <stop offset="100%" style="stop-color:#ff00ff;stop-opacity:1" />
            </linearGradient>

            <!-- Energy pulse gradient -->
            <linearGradient id="energy-pulse" x1="0%" y1="0%" x2="100%" y2="0%">
                <stop offset="0%" style="stop-color:#00ffff;stop-opacity:0" />
                <stop offset="50%" style="stop-color:#00ffff;stop-opacity:1" />
                <stop offset="100%" style="stop-color:#00ffff;stop-opacity:0" />
            </linearGradient>
        </defs>

        <!-- Main flux capacitor circle -->
        <circle cx="30" cy="30" r="20" fill="none" stroke="url(#cyber-gradient)" stroke-width="2" filter="url(#neon-glow)"/>
        <circle cx="30" cy="30" r="15" fill="none" stroke="currentColor" stroke-width="1" opacity="0.5"/>

        <!-- Energy bolt / lightning (flux capacitor style) -->
        <path d="M 35 20 L 28 30 L 32 30 L 25 40 M 30 25 L 35 35"
              stroke="url(#cyber-gradient)"
              stroke-width="2.5"
              fill="none"
              stroke-linecap="round"
              stroke-linejoin="round"
              filter="url(#neon-glow)"/>

        <!-- Speed lines -->
        <line x1="22" y1="15" x2="18" y2="12" stroke="currentColor" stroke-width="1.5" opacity="0.6"/>
        <line x1="38" y1="15" x2="42" y2="12" stroke="currentColor" stroke-width="1.5" opacity="0.6"/>
        <line x1="22" y1="45" x2="18" y2="48" stroke="currentColor" stroke-width="1.5" opacity="0.6"/>
        <line x1="38" y1="45" x2="42" y2="48" stroke="currentColor" stroke-width="1.5" opacity="0.6"/>

        <!-- FLUX text - cyberpunk style -->
        <g font-family="'Arial Black', 'Arial Bold', sans-serif" font-weight="900" filter="url(#neon-glow)">
            <!-- F -->
            <path d="M 65 20 L 65 40 M 65 20 L 78 20 M 65 29 L 75 29"
                  stroke="currentColor" stroke-width="3.5" fill="none" stroke-linecap="round" stroke-linejoin="round"/>

            <!-- L -->
            <path d="M 85 20 L 85 40 L 98 40"
                  stroke="currentColor" stroke-width="3.5" fill="none" stroke-linecap="round" stroke-linejoin="round"/>

            <!-- U -->
            <path d="M 105 20 L 105 35 Q 105 40 110 40 Q 115 40 115 35 L 115 20"
                  stroke="currentColor" stroke-width="3.5" fill="none" stroke-linecap="round"/>

            <!-- X -->
            <path d="M 122 20 L 135 40 M 135 20 L 122 40"
                  stroke="currentColor" stroke-width="3.5" fill="none" stroke-linecap="round"/>
        </g>

        <!-- Underline energy beam -->
        <line x1="65" y1="45" x2="135" y2="45"
              stroke="url(#cyber-gradient)"
              stroke-width="2"
              opacity="0.8"
              filter="url(#neon-glow)"/>

        <!-- Tech dots -->
        <circle cx="60" cy="30" r="1.5" fill="currentColor" opacity="0.7"/>
        <circle cx="140" cy="30" r="1.5" fill="currentColor" opacity="0.7"/>

        <!-- Version indicator -->
        <text x="145" y="43" font-family="monospace" font-size="7" fill="currentColor" opacity="0.5">v3.0</text>
    </svg>
</template>

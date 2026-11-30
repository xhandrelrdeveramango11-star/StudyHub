<?php
// One motivational line per day (it changes at midnight, Philippine time).
function daily_quote(): string {
    static $q = [
        'Small steps every day add up to big results.',
        'You do not have to be perfect. You just have to keep showing up.',
        'If you can explain it simply, you understand it.',
        'Every question you ask makes the whole room smarter.',
        'Progress, not perfection.',
        'Mistakes are proof that you are trying.',
        'Teaching someone else is the fastest way to learn.',
        'Focus for twenty minutes. Then take a short break. Repeat.',
        'The best time to study was yesterday. The next best time is now.',
        'Confusion is the first step toward understanding.',
        'Your future self will thank you for studying today.',
        'Learning is not a race. Go at your own pace, but keep going.',
        'Ask. Explain. Improve. Repeat.',
        'One more page, one more problem, one more day.',
        'Great things are built from consistent habits.',
        'Curiosity turns hard lessons into interesting ones.',
        'You are closer to understanding than you were an hour ago.',
        'Share what you know. Someone out there needs it.',
        'Discipline is choosing what you want most over what you want now.',
        'Rest is part of studying. Recharge, then come back strong.',
        'Every expert was once a beginner who did not quit.',
        'Be kind to your classmates. Everyone is still learning.',
    ];
    return $q[(int)date('z') % count($q)];
}

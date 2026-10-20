<?php

declare(strict_types=1);
// Simple sticky error
$this->flash->add(
    'Database connection failed.',
    MessageType::ERROR,
    FeedbackOptions::sticky()->withTitle('Critical Error')->toArray(),
);

// Quick success toast
$this->flash->add(
    'Profile saved.',
    MessageType::SUCCESS,
    FeedbackOptions::quick(2500)->toArray(),
);

// Warning that needs the user to read it
$this->flash->add(
    'Your session expires in 5 minutes.',
    MessageType::WARNING,
    FeedbackOptions::persistent(15000)
        ->withTitle('Session Notice')
        ->withExtra(['session_id' => $sessionId])
        ->toArray(),
);

// Inside controller
return $this->respondError(
    $isAjax,
    'Deletion session expired. Please try again.',
    $redirectUrl,
    MessageType::WARNING,
    HttpStatusCode::HTTP_BAD_REQUEST,
    feedbackOptions: FeedbackOptions::default()
        ->withTitle('Session Expired')
        ->withDuration(8000)
        ->toArray(),
);

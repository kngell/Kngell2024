<?php

declare(strict_types=1);
enum FeedbackScenario: string
{
    case OPEN = 'open';
    case CLOSE = 'close';
    case CLICK_OPEN_FAIL = 'clickOpenFail';
    case SUBMIT = 'submit';
    case DELETE = 'delete';
    case BACKGROUND = 'background';
}

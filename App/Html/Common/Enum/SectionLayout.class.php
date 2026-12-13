<?php

declare(strict_types=1);

enum SectionLayout: string
{
    case LAYOUT_STANDARD = 'standard';
    case LAYOUT_TWO_COLUMNS = 'two-columns';
    case LAYOUT_GRID = 'grid';
    case LAYOUT_GRID_TWO_COLUMNS = 'grid-two-columns';
    case LAYOUT_GRID_THREE_COLUMNS = 'grid-three-columns';
    case LAYOUT_GRID_FOUR_COLUMNS = 'grid-four-columns';
    case LAYOUT_CUSTOM_ROWS = 'custom-rows';
    case LAYOUT_CUSTOM = 'custom';
}

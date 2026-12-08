<?php

namespace Karabin\Fabriq\Enums;

enum MenuItemType: string
{
    case INTERNAL = 'internal';
    case EXTERNAL = 'external';
    case FILE = 'file';
    case HEADING = 'heading';
}

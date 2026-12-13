<?php

declare(strict_types=1);

enum AttachmentKind: string
{
    case INSPECTION_REPORT = 'inspection_report';
    case PACKING_SLIP = 'packing_slip';
    case TRANSPORT_DOCUMENT = 'transport_document';
    case DELIVERY_NOTE = 'delivery_note';
    case DAMAGE_PHOTO = 'damage_photo';
    case OTHER = 'other';
}
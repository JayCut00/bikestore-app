<?php

namespace App;

enum ApprovalEvent: string
{
    case Proposed = 'proposed';
    case OwnerApproved = 'owner_approved';
    case OwnerRejected = 'owner_rejected';
    case Sent = 'sent';
    case CustomerApproved = 'customer_approved';
    case CustomerDeclined = 'customer_declined';
    case Withdrawn = 'withdrawn';
}

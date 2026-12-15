<?php

namespace App\Http\Resources;

use App\Models\DemoTicket;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin DemoTicket
 */
class DemoTicketResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'subject' => $this->subject,
            'customer_email' => $this->customer_email,
            'workspace' => $this->workspace->name,
        ];
    }
}

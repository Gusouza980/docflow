<?php

namespace App\Actions\Tickets;

use App\Models\TicketMessage;
use App\Models\TicketMessageAttachment;
use App\Support\Files\FileVault;
use Illuminate\Http\UploadedFile;

class StoreTicketMessageAttachment
{
    public function __construct(private FileVault $vault) {}

    public function execute(
        TicketMessage $message,
        UploadedFile $file,
        bool $visibleToClient = true,
    ): TicketMessageAttachment {
        $stored = $this->vault->store($message->organization, $file, "tickets/{$message->ticket_id}");

        return $message->attachments()->create([
            'organization_id' => $message->organization_id,
            'disk' => $stored->disk,
            'path' => $stored->path,
            'original_name' => $stored->originalName,
            'mime_type' => $stored->mimeType,
            'size' => $stored->size,
            'visible_to_client' => $visibleToClient,
        ]);
    }
}

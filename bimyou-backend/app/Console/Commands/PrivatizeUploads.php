<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Document;
use App\Models\Message;
use App\Support\Uploads;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PrivatizeUploads extends Command
{
    protected $signature = 'bimyou:privatize-uploads {--dry-run : List what would be moved without moving anything}';

    protected $description = 'Move identity documents and chat attachments from the public disk to the private disk.';

    public function handle(): int
    {
        $public = Uploads::disk();
        $private = Uploads::privateDisk();

        if ($public === $private) {
            $this->warn('The public and private disks are the same; nothing to move.');

            return self::SUCCESS;
        }

        $paths = Document::query()->whereNotNull('file_path')->pluck('file_path')
            ->merge(Message::query()->whereNotNull('attachment_path')->pluck('attachment_path'))
            ->unique();

        $moved = 0;

        foreach ($paths as $path) {
            if (! Storage::disk($public)->exists($path)) {
                continue;
            }

            $this->line(($this->option('dry-run') ? '[dry-run] ' : '').$path);

            if ($this->option('dry-run')) {
                $moved++;

                continue;
            }

            Storage::disk($private)->put($path, Storage::disk($public)->get($path));
            Storage::disk($public)->delete($path);
            $moved++;
        }

        $this->info(sprintf('%d file(s) %s.', $moved, $this->option('dry-run') ? 'would be moved' : 'moved'));

        return self::SUCCESS;
    }
}

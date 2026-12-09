<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class SecureWorkspaceCaseFiles extends Command
{
    protected $signature = 'workspaces:secure-case-files';

    protected $description = 'Move existing public case files into private workspace storage';

    public function handle(): int
    {
        $missingFiles = 0;
        $files = DB::table('case_files')->orderBy('id')->get();

        foreach ($files as $file) {
            $destination = $file->workspace_id . '/' . $file->case_id . '/' . basename($file->file);
            $sourceExists = Storage::disk('files')->exists($file->file);
            $destinationExists = Storage::disk('private_files')->exists($destination);

            if ($destinationExists && $sourceExists) {
                if ($this->fileHash('private_files', $destination) !== $this->fileHash('files', $file->file)) {
                    throw new RuntimeException("File content mismatch while securing case file {$file->id}.");
                }
            } elseif ($sourceExists) {
                $stream = Storage::disk('files')->readStream($file->file);
                if (! is_resource($stream)) {
                    throw new RuntimeException("Unable to read case file {$file->id}.");
                }

                try {
                    $stored = Storage::disk('private_files')->writeStream($destination, $stream);
                } finally {
                    fclose($stream);
                }

                if (! $stored || ! Storage::disk('private_files')->exists($destination)) {
                    throw new RuntimeException("Unable to secure case file {$file->id}.");
                }
            } elseif (! $destinationExists) {
                $this->warn("Case file {$file->id} is missing from both storage locations.");
                $missingFiles++;
                continue;
            }

            if ($sourceExists && $this->fileHash('private_files', $destination) !== $this->fileHash('files', $file->file)) {
                throw new RuntimeException("File content mismatch while securing case file {$file->id}.");
            }

            if ($sourceExists && $file->file !== $destination) {
                if (! Storage::disk('files')->delete($file->file)) {
                    throw new RuntimeException("Unable to remove the public copy of case file {$file->id}.");
                }
            }

            if ($file->file !== $destination) {
                DB::table('case_files')->where('id', $file->id)->update([
                    'file' => $destination,
                    'updated_at' => now(),
                ]);
            }
        }

        if ($missingFiles > 0) {
            $this->error("Completed with {$missingFiles} missing case file(s); review the warnings.");

            return self::FAILURE;
        }

        $this->info('Existing case files are now stored privately.');

        return self::SUCCESS;
    }

    private function fileHash(string $disk, string $path): string
    {
        $stream = Storage::disk($disk)->readStream($path);
        if (! is_resource($stream)) {
            throw new RuntimeException("Unable to read {$path} from {$disk} storage.");
        }

        try {
            $context = hash_init('sha256');
            hash_update_stream($context, $stream);

            return hash_final($context);
        } finally {
            fclose($stream);
        }
    }
}

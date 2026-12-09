<?php

namespace App\Actions\Voter;

use App\Imports\VotersImport;
use App\Models\Election;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Facades\Excel;

class ImportVotersAction
{
    public function __construct(
        private readonly GenerateTokenAction $generateTokenAction,
    ) {}

    /**
     * @return array{imported: int, duplicates: int, tokens_generated: int, errors: list<string>}
     */
    public function execute(
        Election $election,
        UploadedFile $file,
        bool $autoCreateClassrooms = false,
        bool $generateTokensImmediately = false,
    ): array {
        $import = new VotersImport($election, $autoCreateClassrooms);
        Excel::import($import, $file);

        $tokensGenerated = 0;

        if ($generateTokensImmediately && $import->importedCount > 0) {
            $tokensGenerated = $this->generateTokenAction->generateBulkForElection($election, false);
        }

        return [
            'imported' => $import->importedCount,
            'duplicates' => $import->duplicateCount,
            'tokens_generated' => $tokensGenerated,
            'errors' => $import->errors,
        ];
    }
}

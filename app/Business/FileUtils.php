<?php
namespace App\Business;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use stdClass;

class FileUtils
{
    public function SavePostFile(UploadedFile $file, ?string $FilePath = ''): stdClass {
        $json_data = new StdClass;
        try {
            $json_data->ClientOriginalName = strtolower($file->getClientOriginalName());
            $json_data->ClientOriginalExtension = strtolower($file->getClientOriginalExtension());
            $json_data->ClientMimeType = $file->getClientMimeType();
            $json_data->guessClientExtension = $file->guessClientExtension();
            $json_data->getSize = $file->getSize();
            $json_data->isValid = $file->isValid();
            $json_data->MaxFilesize = $file->getMaxFilesize();
            $json_data->SavedFileName = strtolower($file->getClientOriginalName());
            $json_data->SavedFileName .= ".$json_data->ClientOriginalExtension";
            $json_data->SavedFilePath = "$FilePath";

            $FullPath = "$json_data->SavedFilePath/$json_data->SavedFileName";

            if (Storage::disk('chats_files')->exists($FullPath)) {
                Storage::disk('chats_files')->delete($FullPath);
            }

            if (!$file->storeAs($json_data->SavedFilePath, $json_data->SavedFileName, 'chats_files')) {
                $json_data->msg = "Error moving uploading file! ";
                $json_data->error = true;
            }

            $json_data->FullPath = env('APP_FILE_PATH', 'external_files') . "/$FullPath";

            return $json_data;

        } catch (\Throwable $th) {
            $json_data->msg = $th->getMessage();
            $json_data->error = true;
            Log::debug('\n\r-----------------------------------\n\r\n\r reciveFileMessage File Path: ', [$th]);
            return $json_data;
        }
    }

    public function MoveFile(UploadedFile $file, ?string $FilePath = '', ?string $file_name = null): stdClass
    {
        $json_data = new StdClass;
        try {

            $json_data->ClientOriginalName = $file->getClientOriginalName();
            $json_data->ClientOriginalExtension = $file->getClientOriginalExtension();
            $json_data->ClientMimeType = $file->getClientMimeType();
            $json_data->guessClientExtension = $file->guessClientExtension();
            $json_data->getSize = $file->getSize();
            $json_data->isValid = $file->isValid();
            $json_data->MaxFilesize = $file->getMaxFilesize();
            $json_data->SavedFileName = $file_name ? $file_name : $file->hashName();
            $json_data->SavedFileName .= ".$json_data->ClientOriginalExtension";
            $json_data->SavedFilePath = "$FilePath";

            $FullPath = "$json_data->SavedFilePath/$json_data->SavedFileName";

            if (Storage::disk('chats_files')->exists($FullPath)) {
                Storage::disk('chats_files')->delete($FullPath);
            }

            if (!$file->storeAs($json_data->SavedFilePath, $json_data->SavedFileName, 'chats_files')) {
                $json_data->msg = "Error moving uploading file! ";
                $json_data->error = true;
            }

            $json_data->FullPath = env('APP_FILE_PATH', 'external_files') . "/$FullPath";
            return $json_data;

        } catch (\Throwable $th) {
            $json_data->msg = $th->getMessage();
            $json_data->error = true;
            Log::debug('\n\r-----------------------------------\n\r\n\r reciveFileMessage File Path: ', [$th]);
            return $json_data;
        }
    }

    static public function trateFileExtension($fileExtension): int
    {
        $extensions = [
            'imageExtensions' => ['png', 'jpeg', 'jpg'],
            'documentExtensions' => ['pdf', 'csv', 'xls', 'xlsx', 'doc', 'txt'],
            'audioExtensions' => ['ogg', 'oga','opus','weba', 'mp3', 'acc'],
            'videoExtensions' => ['mp4', 'webm']
        ];

        foreach ($extensions as $key => $extension) {
            if (Str::contains($fileExtension, $extension)) {
                switch ($key) {
                    case 'imageExtensions':
                        $file_type = 2;
                        break;
                    case 'audioExtensions':
                        $file_type = 3;
                        break;
                    case 'videoExtensions':
                        $file_type = 4;
                        break;
                    default:
                    $file_type = 5;
                        break;
                }
            }
        }

        return $file_type;
    }
}

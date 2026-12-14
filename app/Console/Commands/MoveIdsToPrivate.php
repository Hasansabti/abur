<?php


namespace App\Console\Commands;

use App\Models\Client\Companion;
use App\Models\Client\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MoveIdsToPrivate extends Command
{
    protected $signature = 'ids:move-private';
    protected $description = 'نقل صور الهوية ومستندات المرافقين من القرص العام إلى القرص الخاص';

    public function handle()
    {
        $public = Storage::disk('public');
        $local  = Storage::disk('local');
        $moved  = 0;

        foreach (User::whereNotNull('id_image')->get() as $u) {
            $old = str_replace('storage/', '', $u->id_image);
            if (!$public->exists($old)) continue;

            $new = 'ids/' . Str::uuid() . '.' . pathinfo($old, PATHINFO_EXTENSION);
            $local->put($new, $public->get($old));
            $public->delete($old);
            $u->update(['id_image' => $new]);
            $moved++;
        }

        foreach (Companion::whereNotNull('id_document_path')->get() as $c) {
            $old = str_replace('storage/', '', $c->id_document_path);
            if (!$public->exists($old)) continue;

            $new = 'companions/documents/' . Str::uuid() . '.' . pathinfo($old, PATHINFO_EXTENSION);
            $local->put($new, $public->get($old));
            $public->delete($old);
            $c->update(['id_document_path' => $new]);
            $moved++;
        }

        $this->info("تم نقل {$moved} ملف.");
    }
}
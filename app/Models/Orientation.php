<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Orientation extends Model
{
    use HasFactory;
    protected $table ='orientation';
    protected $fillable = ['name'];
    protected $hidden=['created_at' ,'updated_at'];

    /**
     * Renomme le service ET toutes ses références : son nom est stocké comme
     * simple chaîne (pas de clé étrangère) dans les comptes du service, le
     * service parent des Chefs de Service, les courriers qui lui
     * sont assignés ou qui en proviennent (interne), et ses notifications.
     * Sans cela, renommer un service coupe ses agents de leurs courriers.
     */
    public function renameTo(string $newName): void
    {
        $old = $this->name;

        if ($old === $newName) {
            return;
        }

        DB::transaction(function () use ($old, $newName) {
            $this->update(['name' => $newName]);

            // Comptes du service lui-même (pas les rôles "à la carte", dont
            // "service" contient leur propre nom ou titre de poste).
            User::where('service', $old)->whereNull('role_kind')->update(['service' => $newName]);
            User::where('division_of', $old)->update(['division_of' => $newName]);

            Tabdepot::withTrashed()->where('service_assigne', $old)
                ->where(fn ($q) => $q->whereNull('destination_type')->orWhere('destination_type', 'service'))
                ->update(['service_assigne' => $newName, 'updated_at' => DB::raw('updated_at')]);
            Tabdepot::withTrashed()->where('origine', 'interne')->where('origine_detail', $old)
                ->update(['origine_detail' => $newName, 'updated_at' => DB::raw('updated_at')]);

            ServiceNotification::where('service', $old)->update(['service' => $newName]);
        });
    }
}

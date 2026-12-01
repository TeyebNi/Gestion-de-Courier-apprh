<?php

namespace App\Http\Controllers;

use App\Models\Orientation;
use App\Models\Tabdepot;
use App\Models\User;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

use App\Traits\ExportsCsv;

class OrientationController extends Controller
{
    use ExportsCsv;

    public function index(Request $request)
    {
        $search = $request->input('search');
        $query = Orientation::orderby('id', 'asc');
        if ($search) {
            $query->where('name', 'like', "%{$search}%");
        }
        $client['orientation'] = $query->paginate(10)->appends(['search' => $search]);
        return view('orientation.index', $client)->with('search', $search);
    }

    public function exportExcel()
    {
        $orientations = Orientation::orderby('id', 'asc')->get();

        return $this->streamCsv(
            $orientations,
            ['N°', 'Orientation'],
            fn ($o, $i) => [$i + 1, $o->name],
            'orientations'
        );
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('orientation', 'name')],
        ], [
            'name.required' => __('Veuillez entrer le nom de l\'orientation.'),
            'name.unique' => __('Cette orientation existe déjà.'),
        ]);

        $orientation = Orientation::create([
            'name' => $request->name,
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "L'orientation « {$orientation->name} » a été ajoutée avec succès.",
                'name' => $orientation->name,
            ]);
        }

        return redirect()->route('orientation.index')->with('success', __('L\'orientation « :name » a été ajoutée avec succès.', ['name' => $orientation->name]));
    }

    public function update(Request $request, Orientation $orientation)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('orientation', 'name')->ignore($orientation->id)],
        ], [
            'name.required' => __('Veuillez entrer le nom de l\'orientation.'),
            'name.unique' => __('Cette orientation existe déjà.'),
        ]);

        // Met aussi à jour les comptes, courriers et notifications qui
        // référencent l'ancien nom (voir Orientation::renameTo()).
        $orientation->renameTo($request->name);

        return redirect()->route('orientation.index')->with('success', __('Orientation #:id modifiée avec succès.', ['id' => $orientation->id]));
    }

    public function destroy(Orientation $orientation)
    {
        // Le nom de l'orientation est référencé comme simple chaîne (pas de clé
        // étrangère) dans service_assigne, origine_detail (demandes internes) et
        // le service des comptes utilisateurs : vérifier les trois avant de
        // supprimer, sinon les enregistrements existants deviennent orphelins.
        $demandesAssignees = Tabdepot::where('service_assigne', $orientation->name)->count();
        $demandesOrigine = Tabdepot::where('origine', 'interne')->where('origine_detail', $orientation->name)->count();
        $usersUtilisant = User::where('service', $orientation->name)->count();

        if ($demandesAssignees + $demandesOrigine + $usersUtilisant > 0) {
            return redirect()->route('orientation.index')->with('error', __('Impossible de supprimer « :name » : encore utilisée par :demandesassignees courrier(s) assigné(s), :demandesorigine courrier(s) interne(s) et :usersutilisant compte(s) utilisateur.', ['name' => $orientation->name, 'demandesassignees' => $demandesAssignees, 'demandesorigine' => $demandesOrigine, 'usersutilisant' => $usersUtilisant]));
        }

        $id = $orientation->id;
        $orientation->delete();

        return redirect()->route('orientation.index')->with('success', __('Orientation #:id supprimée avec succès.', ['id' => $id]));
    }
}
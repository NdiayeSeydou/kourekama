<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Support\Facades\Crypt;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Stock;
use App\Models\Product;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;




class StocksController extends Controller
{

    //  Liste des stocks
    public function index()
    {
        $stocks = Stock::latest()->paginate(12);
        return view('admin.stocks.listes', compact('stocks'));
    }


    //  Formulaire d’ajout
    public function create()
    {
        $stocks = Stock::all();
        return view('admin.stocks.add', compact('stocks'));
    }

    // voir un stock 
    // Historique des entrées du produit (toutes dates confondues)
    public function show($encryptedId)
    {
        $id = Crypt::decrypt($encryptedId);

        // Stock principal
        $stock = Stock::findOrFail($id);

        // Toutes les entrées du produit
        $entries = Stock::where('nom_produit', $stock->nom_produit)
            ->orderBy('date', 'desc')
            ->get();

        return view('admin.stocks.show', compact('stock', 'entries'));
    }



    // Affiche toutes les entrées pour un produit à une date donnée (YYYY-MM-DD)
    // public function historyByDate($encryptedId, $date)
    // {
    //     $id = Crypt::decrypt($encryptedId);
    //     $stock = Stock::findOrFail($id);

    //     // Normaliser date
    //     $day = date('Y-m-d', strtotime($date));

    //     $entries = Stock::where('nom_produit', $stock->nom_produit)
    //         ->whereDate('date', $day)
    //         ->orderBy('date', 'desc')
    //         ->get();

    //     return view('admin.stocks.show', compact('stock', 'entries', 'day'));
    // }




    // Supprimer toutes les entrées pour un produit à une date donnée
public function deleteEntriesByDate($encryptedId, $date)
{
    $id = Crypt::decrypt($encryptedId);
    $stock = Stock::findOrFail($id);

    $day = \Carbon\Carbon::parse($date)->format('Y-m-d');

    Stock::where('nom_produit', $stock->nom_produit)
        ->whereDate('date', $day)
        ->delete();

    return redirect()
        ->route('admin.stocks.index', Crypt::encrypt($stock->id))
        ->with('success', "Entrées du {$day} supprimées.");
}


    // // Formulaire d'édition d'une entrée spécifique (historique)
    // public function editEntry($encryptedId)
    // {
    //     $id = Crypt::decrypt($encryptedId);
    //     $entry = Stock::findOrFail($id);

    //     return view('admin.stocks.update_entry', compact('entry'));
    // }

    // // Mise à jour d'une entrée spécifique
    // public function updateEntry(Request $request, $encryptedId)
    // {
    //     $id = Crypt::decrypt($encryptedId);
    //     $entry = Stock::findOrFail($id);

    //     $data = $request->validate([

    //         'quantite_entree' => 'required|integer|min:0',
    //         'date' => 'nullable|date',
    //     ]);

    //     if ($request->filled('date')) {
    //         $data['date'] = date('Y-m-d H:i:s', strtotime($request->input('date')));
    //     }

    //     // Mettre à jour le prix total pour cette entrée

    //     $entry->update($data);

    //     return redirect()->route('admin.stocks.show', Crypt::encrypt($entry->id_stock))
    //         ->with('success', 'Entrée mise à jour.');
    // }

    // //supprimé une entrée de stock
    // public function deleteEntry($encryptedId)
    // {
    //     $id = Crypt::decrypt($encryptedId);
    //     $entry = Stock::findOrFail($id);

    //     $entry->delete();

    //     return back()->with('success', 'Entrée supprimée avec succès.');
    // }


    //  Enregistrer un stock
    public function store(Request $request)
    {
        $request->validate([
            'nom_produit.*' => 'required|string',
            'quantite_entree.*' => 'required|integer|min:1',
            'prix_unitaire.*' => 'required|numeric|min:0',
            'images.*' => 'nullable|image|max:2048',
            'date.*' => 'nullable|date',
        ]);

        $nomProduits = $request->nom_produit;
        $quantites = $request->quantite_entree;
        $prixUnitaires = $request->prix_unitaire;
        $images = $request->file('images');

        foreach ($nomProduits as $index => $nom) {
            $data = [
                'nom_produit' => $nom,
                'quantite_entree' => $quantites[$index],
                'quantite_sortie' => 0,
                'prix_unitaire' => $prixUnitaires[$index],
                'alerte_stock' => 5,
            ];

            // Upload image si présente
            if (isset($images[$index]) && $images[$index]) {
                $data['image'] = $images[$index]->store('stocks', 'public');
            }

            // Calcul prix total
            $data['prix_total'] = $data['quantite_entree'] * $data['prix_unitaire'];

            // date de l'entrée si fournie
            if (isset($request->date[$index]) && $request->date[$index]) {
                $data['date'] = date('Y-m-d H:i:s', strtotime($request->date[$index]));
            }

            // Créer le stock
            Stock::create($data);
        }

        return redirect()->route('admin.stocks.index')->with('success', 'Stocks enregistrés avec succès.');
    }

    // Formulaire d’édition
    public function edit($encryptedId)
    {
        $id = Crypt::decrypt($encryptedId);
        $stock = Stock::findOrFail($id);

        return view('admin.stocks.update', compact('stock'));
    }



    //Mise à jour du stock
    public function update(Request $request, $encryptedId)
    {
        $id = Crypt::decrypt($encryptedId);
        $stock = Stock::findOrFail($id);

        $data = $request->validate([
            'nom_produit' => 'required|string',
            'quantite_entree' => 'required|integer|min:0',
            'prix_unitaire' => 'required|numeric|min:0',
            'alerte_stock' => 'nullable|integer|min:0',
            'image' => 'nullable|image|max:2048',
            'date' => 'nullable|date',
        ]);

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('stocks', 'public');
        }

        // gérer la date si fournie
        if ($request->filled('date')) {
            $data['date'] = date('Y-m-d H:i:s', strtotime($request->input('date')));
        }

        // Quantité sortie actuelle (non modifiable)
        $quantite_sortie = $stock->quantite_sortie;

        // Nouveau stock disponible
        $quantite_dispo = $data['quantite_entree'] - $quantite_sortie;

        if ($quantite_dispo < 0) {
            return back()->withErrors([
                'quantite_entree' => 'La quantité entrée ne peut pas être inférieure à la quantité déjà vendue.'
            ]);
        }

        $data['prix_total'] = $quantite_dispo * $data['prix_unitaire'];

        // Réinjecter la quantité sortie inchangée
        $data['quantite_sortie'] = $quantite_sortie;

        $stock->update($data);

        return redirect()->route('admin.stocks.index')
            ->with('success', 'Stock mis à jour.');
    }



    //  Supprimer un stock
    public function destroy($encryptedId)
    {

        $id = Crypt::decrypt($encryptedId);

        $stock = Stock::findOrFail($id);

        $stock->delete();

        return redirect()->route('admin.stocks.index')
            ->with('success', 'Stock supprimé avec succès.');
    }



    // //Ajouter une quantité a un produit existant
    public function addQuantity(Request $request)
    {
        $request->validate([
            'stock_id' => 'required|exists:stocks,id',
            'quantite_entree' => 'required|integer|min:1',
            'date' => 'nullable|date',
        ]);

        // Récupérer le stock principal
        $stock = Stock::findOrFail($request->stock_id);

        // 🔥 1. CRÉER UNE NOUVELLE LIGNE D'HISTORIQUE (sans écraser)
        $nouvelleEntree = new Stock();
        $nouvelleEntree->nom_produit = $stock->nom_produit;
        $nouvelleEntree->quantite_entree = $request->quantite_entree;
        $nouvelleEntree->quantite_sortie = 0;

        // important : on utilise le prix unitaire du stock principal
        $nouvelleEntree->prix_unitaire = $stock->prix_unitaire;
        $nouvelleEntree->prix_total = $request->quantite_entree * $stock->prix_unitaire;

        // Gestion de la date
        if ($request->filled('date')) {
            $nouvelleEntree->date = date('Y-m-d H:i:s', strtotime($request->date));
        } else {
            $nouvelleEntree->date = now();
        }

        $nouvelleEntree->save();


        // 🔥 2. METTRE À JOUR LE STOCK PRINCIPAL
        $stock->quantite_entree += $request->quantite_entree;
        $stock->prix_total = $stock->quantite_entree * $stock->prix_unitaire;
        $stock->save();

        return redirect()->route('admin.stocks.index')
            ->with('success', 'Nouvelle quantité ajoutée avec succès.');
    }


    // // Prix total du stock disponible
    // public function totalStockValue()
    // {
    //     // Récupérer tous les produits sous forme groupée (par nom)
    //     $stocks = Stock::select('nom_produit')
    //         ->groupBy('nom_produit')
    //         ->get();

    //     $total = 0;

    //     foreach ($stocks as $item) {
    //         // Récupérer le stock principal (la première entrée)
    //         $principal = Stock::where('nom_produit', $item->nom_produit)
    //             ->orderBy('id', 'asc')
    //             ->first();

    //         if ($principal) {
    //             // Calcul de la quantité disponible réelle
    //             $qtyAvailable = $principal->quantite_entree - $principal->quantite_sortie;

    //             if ($qtyAvailable > 0) {
    //                 // Ajouter au total général
    //                 $total += $qtyAvailable * $principal->prix_unitaire;
    //             }
    //         }
    //     }

    //     return $total;
    // }

    // // Vérifier le PIN envoyé en AJAX
    // public function checkPin(Request $request)
    // {
    //     $request->validate([
    //         'pin' => 'required|min:4|max:6',
    //     ]);

    //     $user = Auth::user();

    //     if (!Hash::check($request->pin, $user->stock_pin)) {
    //         return response()->json(['success' => false, 'message' => 'Code PIN incorrect.']);
    //     }

    //     return response()->json(['success' => true]);
    // }

    // // Modifier le PIN
    // public function updatePin(Request $request)
    // {
    //     // Accept either the old field names (current_password/new_password)
    //     // or the new PIN-specific names (current_pin/new_pin).
    //     $validator = Validator::make($request->all(), [
    //         'current_pin' => 'required_without:current_password|min:4|max:6',
    //         'current_password' => 'required_without:current_pin|min:4|max:6',
    //         'new_pin' => 'required_without:new_password|min:4|max:6|confirmed',
    //         'new_password' => 'required_without:new_pin|min:4|max:6|confirmed',
    //     ]);

    //     if ($validator->fails()) {
    //         return back()->withErrors($validator)->withInput();
    //     }

    //     $user = Auth::user();

    //     // Determine which inputs were used
    //     $currentPin = trim($request->input('current_pin', $request->input('current_password', '')));
    //     $newPin = $request->input('new_pin', $request->input('new_password'));

    //     Log::info('Attempting updatePin', ['user_id' => $user->id, 'has_stock_pin' => (bool) $user->stock_pin]);

    //     if (empty($user->stock_pin)) {
    //         return back()->withErrors([
    //             'current_pin' => 'Aucun code PIN défini pour ce compte. Contactez l\'administrateur.'
    //         ]);
    //     }

    //     // Vérifie le PIN actuel
    //     if (!Hash::check($currentPin, $user->stock_pin)) {
    //         return back()->withErrors([
    //             'current_pin' => 'Code PIN actuel incorrect.'
    //         ])->withInput();
    //     }

    //     // Met à jour le PIN
    //     $user->stock_pin = Hash::make($newPin);
    //     $user->save();

    //     return back()->with('success', 'Code PIN mis à jour avec succès !');
    // }


    public function entriesByDate($encryptedId, $date)
    {
        $id = Crypt::decrypt($encryptedId);
        $stock = Stock::findOrFail($id);

        $day = date('Y-m-d', strtotime($date));

        $entries = Stock::where('nom_produit', $stock->nom_produit)
            ->whereDate('date', $day)
            ->get();

        return view('admin.stocks.edit_entries_by_date', compact('stock', 'entries', 'day'));
    }



    public function updateEntriesByDate(Request $request, $encryptedId, $date)
    {
        $id = Crypt::decrypt($encryptedId);
        $stock = Stock::findOrFail($id);

        $day = date('Y-m-d', strtotime($date));

        $request->validate([
            'quantite_entree' => 'required|integer|min:0'
        ]);

        Stock::where('nom_produit', $stock->nom_produit)
            ->whereDate('date', $day)
            ->update([
                'quantite_entree' => $request->quantite_entree
            ]);

        return redirect()
            ->route('admin.stocks.show', Crypt::encrypt($stock->id))
            ->with('success', 'Entrées du ' . $day . ' mises à jour.');
    }

}

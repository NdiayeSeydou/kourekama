@extends('admin.layout.layout_stock')

@section('title', 'Modifier les entrées du stock | Kaoural')
@section('text', 'Modifier les entrées du stock')
@section('suite')

<div class="container mt-4">

    <div class="card shadow-sm mb-4">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">
                Modifier les entrées du produit
                <strong>" {{ $stock->nom_produit }} "</strong>
            </h5>
        </div>

        <div class="card-body">

            <!-- INFO DATE -->
            <div class="alert alert-info mb-4">
                <strong>Date concernée :</strong>
                {{ \Carbon\Carbon::parse($day)->format('d/m/Y') }}
            </div>

            <!-- RÉCAP DES ENTRÉES -->
            <div class="table-responsive mb-4">
                <table class="table table-bordered align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>#</th>
                            <th>Quantité entrée</th>
                            <th>Date exacte</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($entries as $index => $entry)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td>{{ $entry->quantite_entree }}</td>
                                <td>
                                    {{ $entry->date ? \Carbon\Carbon::parse($entry->date)->format('d/m/Y H:i') : '-' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="table-secondary">
                        <tr>
                            <th>Total</th>
                            <th colspan="2">
                                {{ $entries->sum('quantite_entree') }}
                            </th>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- FORMULAIRE DE MODIFICATION -->
            <form action="{{ route('admin.stocks.entries.updateByDate', [Crypt::encrypt($stock->id), $day]) }}"
                  method="POST">
                @csrf
                @method('PUT')

                <div class="row g-3 align-items-end">

                    <div class="col-md-6">
                        <label class="form-label fw-bold">
                            Nouvelle quantité totale pour cette date
                        </label>
                        <input type="number"
                               name="quantite_entree"
                               class="form-control"
                               min="0"
                               required
                               value="{{ old('quantite_entree', $entries->sum('quantite_entree')) }}">
                        <small class="text-muted">
                            Cette valeur remplacera la quantité totale du
                            {{ \Carbon\Carbon::parse($day)->format('d/m/Y') }}
                        </small>
                    </div>

                    <div class="col-md-6 text-end">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i> Enregistrer
                        </button>

                        <a href="{{ url()->previous() }}"
                           class="btn btn-secondary ms-2">
                            Annuler
                        </a>
                    </div>

                </div>
            </form>

        </div>
    </div>

</div>

@endsection

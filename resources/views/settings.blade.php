@extends('admin.layout.layout_settings')
@section('title', 'Paramètre | kaoural')
@section('suite')

<div class="app-body">

    <form action="{{ route('admin.settings.update') }}" method="POST">
        @csrf
        @method('POST')

        <div class="row gx-4">
            <div class="col-xxl-12">
                <div class="card">
                    <div class="card-body">

                        <!-- Infos personnelles -->
                        <div class="mb-4">
                            <label for="fullName" class="form-label">Nom Complet</label>
                            <input type="text" name="name"
                                   value="{{ old('name', auth()->user()->name) }}"
                                   class="form-control" placeholder="Votre nom" required>
                            @error('name')
                                <div class="text-danger small">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-4">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" name="email"
                                   value="{{ old('email', auth()->user()->email) }}"
                                   class="form-control" placeholder="Votre email" required>
                            @error('email')
                                <div class="text-danger small">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Mot de passe -->
                        <div class="mb-4">
                            <label class="form-label">Mot de passe actuel</label>
                            <input type="password" name="current_password" class="form-control"
                                   placeholder="Entrez votre mot de passe actuel si vous voulez le changer">
                            @error('current_password')
                                <div class="text-danger small">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-4">
                            <label class="form-label">Nouveau mot de passe</label>
                            <input type="password" name="new_password" class="form-control"
                                   placeholder="Entrez votre nouveau mot de passe">
                            @error('new_password')
                                <div class="text-danger small">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-4">
                            <label class="form-label">Confirmer le nouveau mot de passe</label>
                            <input type="password" name="new_password_confirmation" class="form-control"
                                   placeholder="Confirmer votre nouveau mot de passe">
                        </div>

                        <div class="d-flex gap-2 justify-content-end mt-3">
                            <button type="submit" class="btn btn-primary">Mettre à jour</button>
                            <button type="button" class="btn btn-secondary" onclick="window.history.back();">Annuler</button>
                        </div>

                        @if(session('success'))
                            <div class="text-success mt-2">{{ session('success') }}</div>
                        @endif

                    </div>
                </div>
            </div>
        </div>

    </form>

</div>

@endsection

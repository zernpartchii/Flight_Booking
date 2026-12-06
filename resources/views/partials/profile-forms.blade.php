<div class="card">
    <div class="card-header"><h2 class="card-title">Personal details</h2></div>
    <div class="card-body">
        <form method="POST" action="{{ $profileRoute }}" class="needs-validation row g-3" novalidate data-loading="Saving…">
            @csrf @method('PUT')
            <div class="col-md-6">
                <label class="form-label required" for="pfName">Full name</label>
                <input type="text" class="form-control @error('name') is-invalid @enderror" id="pfName" name="name" value="{{ old('name', $user->name) }}" required maxlength="255" autocomplete="name">
                <div class="invalid-feedback">{{ $errors->first('name') ?: 'Enter your name.' }}</div>
            </div>
            <div class="col-md-6">
                <label class="form-label required" for="pfEmail">Email address</label>
                <input type="email" class="form-control @error('email') is-invalid @enderror" id="pfEmail" name="email" value="{{ old('email', $user->email) }}" required autocomplete="email">
                <div class="invalid-feedback">{{ $errors->first('email') ?: 'Enter a valid email address.' }}</div>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="pfPhone">Contact number</label>
                <input type="tel" class="form-control @error('phone') is-invalid @enderror" id="pfPhone" name="phone" value="{{ old('phone', $user->phone) }}" pattern="^\+?[0-9\s\-()]{7,20}$" placeholder="+63 917 123 4567" autocomplete="tel">
                <div class="invalid-feedback">{{ $errors->first('phone') ?: 'Enter a valid contact number.' }}</div>
            </div>
            <div class="col-12"><button class="btn btn-primary">Save changes</button></div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header"><h2 class="card-title">Change password</h2></div>
    <div class="card-body">
        <form method="POST" action="{{ $passwordRoute }}" class="needs-validation row g-3" novalidate data-loading="Updating…">
            @csrf @method('PUT')
            <div class="col-md-6">
                <label class="form-label required" for="pwCurrent">Current password</label>
                <input type="password" class="form-control @error('current_password', 'password') is-invalid @enderror" id="pwCurrent" name="current_password" required autocomplete="current-password">
                <div class="invalid-feedback">{{ $errors->password->first('current_password') ?: 'Enter your current password.' }}</div>
            </div>
            <div class="w-100 m-0"></div>
            <div class="col-md-6">
                <label class="form-label required" for="pwNew">New password</label>
                <input type="password" class="form-control @error('password', 'password') is-invalid @enderror" id="pwNew" name="password" required minlength="{{ $minPassword }}" autocomplete="new-password">
                <div class="form-text">At least {{ $minPassword }} characters with letters and numbers.</div>
                <div class="invalid-feedback">{{ $errors->password->first('password') ?: "Use at least {$minPassword} characters." }}</div>
            </div>
            <div class="col-md-6">
                <label class="form-label required" for="pwConfirm">Confirm new password</label>
                <input type="password" class="form-control" id="pwConfirm" name="password_confirmation" required data-match="pwNew" autocomplete="new-password">
                <div class="invalid-feedback">Passwords do not match.</div>
            </div>
            <div class="col-12"><button class="btn btn-primary">Update password</button></div>
        </form>
    </div>
</div>

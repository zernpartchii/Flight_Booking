<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="{{url('assets/css/bootstrap.min.css')}}">
    <link rel="stylesheet" href="{{url('assets/css/dataTables.min.css')}}">
    <link rel="stylesheet" href="{{url('assets/css/style.css')}}">
    <link rel="stylesheet" href="{{url('assets/icon/font/bootstrap-icons.css')}}">
    <link rel="icon" href="{{url('assets/images/airtic.png')}}" type="image/x-icon">

    <!-- include JS method -->
    <script src="{{url('assets/js/jquery-3.5.1.js')}}"></script>
    <script src="{{url('assets/js/bootstrap.bundle.min.js')}}"></script>
    <script src="{{url('assets/js/jquery.dataTables.min.js')}}"></script>
    <script src="{{url('assets/js/dataTables.bootstrap5.min.js')}}"></script>
    <title>Flight Booking</title>
</head>

<body>
    <style>
        body {
            /* padding-top: 20px; */
            /* background-image: url('assets/images/bg6.jpg'); */
            background: #bdc3c7;
            /* fallback for old browsers */
            background: -webkit-linear-gradient(to right, #2c3e50, #bdc3c7);
            /* Chrome 10-25, Safari 5.1-6 */
            background: linear-gradient(to right, #2c3e50, #bdc3c7);
            /* W3C, IE 10+/ Edge, Firefox 16+, Chrome 26+, Opera 12+, Safari 7+ */
        }

        div.form-out {
            box-shadow: 0 4px 8px 0 rgba(0, 0, 0, 0.2), 0 6px 20px 0 rgba(0, 0, 0, 0.19);
            background-color: whitesmoke !important;
            padding: 40px;
            margin-top: 60px;
        }
    </style>

    <nav class="navbar navbar-expand-lg navbar-dark shadow sticky-top" style="background: linear-gradient(to right, #2c3e50, #bdc3c7);">
        <div class="container-fluid">
            <img class="img-fluid mx-auto" src="{{url('assets/images/airtic.png')}}" alt="um-logo" width="50">
            <a class="align-middle navbar-brand mx-auto ms-2 fs-5 text-uppercase text-white">Flight Booking</a>
            <button class="navbar-toggler mx-auto" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse mx-5" id="navbarSupportedContent">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link text-white" href="{{ route('index') }}">
                            <h5 class="m-0"> Home</h5>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-white" href="{{ route('feedback') }}">
                            <h5 class="m-0"> Feedback</h5>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-white" href="{{ route('about') }}">
                            <h5 class="m-0"> About</h5>
                        </a>
                    </li>
                </ul>
                <div class="btn-group">
                    <button type="button" class="btn fw-semibold text-white dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">Login | Sign Up</a>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="{{ route('admin/login') }}">Login | Admin</a></li>
                        <li>
                            <hr class="dropdown-divider">
                        </li>
                        <li><a class="dropdown-item" href="{{ route('login') }}">Login</a></li>
                        <li><a class="dropdown-item" href="{{ route('register') }}">Sing Up</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>
    
    <div class="container-fluid">
        <div class="row d-flex justify-content-center align-items-center mt-5 p-3 mx-3">
            <div class="col-md-2"></div>
            <div class="col-md-8 bg-light shadow p-5">
                <h1 class="text-secondary text-center">SIGN UP PANEL</h1>
                <h3 class="register-heading text-secondary mt-4">PASSENGER REGISTRATION</h3>
                <form action="" method="POST">
                    <div class="d-flex justify-content-between">
                        <div class="form-group col-5">
                            <label for="username">Username</label>
                            <input type="text" class="form-control" name="username" id="username" required />
                        </div>
                        <div class="form-group col-6">
                            <label for="email_id">Email</label>
                            <input type="text" class="form-control" name="email_id" id="email_id" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" class="form-control" name="password" id="password" required pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}" title="Must contain at least one number and one uppercase and lowercase letter,
                                and at least 8 or more characters" />
                    </div>
                    <div class="form-group">
                        <label for="password_repeat">Confirm password</label>
                        <input type="password" class="form-control" name="password_repeat" id="password_repeat" required>
                    </div>
                    <div class="text-center">
                        <button name="signup_submit" type="submit" class="btn btn-lg btn-success w-50 mt-3">
                            <i class="bi-check-circle"></i> Complete
                        </button>
                    </div>
                </form>
            </div>
            <div class="col-md-2"></div>
        </div>
        <footer>
            <em>
                <h5 class="text-light text-center p-0 brand mt-5">
                    <img src="assets/images/airtic.png" height="40px" width="40px" alt="">
                    Flight Booking
                </h5>
            </em>
            <p class="text-light text-center">&copy; <?php echo date('Y') ?></p>
        </footer>
    </div>
</body>

</html>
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
                        <a class="nav-link text-white" href="{{ route('user/index') }}">
                            <h5 class="m-0"> Home</h5>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-white" href="{{ route('user/my_flight') }}">
                            <h5 class="m-0"> My Flights</h5>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-white border-white border-bottom" href="{{ route('user/tickets') }}">
                            <h5 class="m-0"> Tickets</h5>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-white" href="{{ route('user/feedback') }}">
                            <h5 class="m-0"> Feedback</h5>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-white" href="{{ route('user/about') }}">
                            <h5 class="m-0"> About</h5>
                        </a>
                    </li>
                </ul>
                <div class="btn-group">
                    <button type="button" class="btn fw-semibold text-white dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">User</a>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="{{ route('login') }}">Log Out</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <div class="container vh-100">
        <h1 class="text-light brand mt-2 text-center">
            <img src="{{url('assets/images/airtic.png')}}" height="105px" width="105px" alt="">
            E-TICKETS
        </h1>
    </div>
</body>

</html>
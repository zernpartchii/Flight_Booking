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
                        <a class="nav-link text-white" href="{{ route('admin/index') }}">
                            <h5> Dashboard</h5>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-white border-white border-bottom" href="{{ route('admin/add_flight') }}">
                            <h5 class="m-0"> Add Flight</h5>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-white" href="{{ route('admin/list_flights') }}">
                            <h5 class="m-0"> List Flights</h5>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-white" href="{{ route('admin/airlines') }}">
                            <h5 class="m-0"> Manage Airlines</h5>
                        </a>
                    </li>
                </ul>
                <div class="btn-group">
                    <button type="button" class="btn fw-semibold text-white dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">Admin</a>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="{{ route('index') }}">Log Out</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <p class="text-white fs-1 text-center">ADD FLIGHT DETAILS</p>
        <div class="row">
            <div class="col-2"></div>
            <div class="col-8">
                <form action="" method="POST" class="text-white">
                    <div class="form-row mb-4">
                        <div class="col-md-3">
                            <h5>DEPARTURE</h5>
                        </div>
                        <div class="mb-2">
                            <input type="date" name="source_date" class="form-control" required>
                        </div>
                        <div class="mb-2">
                            <input type="time" name="source_time" class="form-control" required>
                        </div>
                    </div>
                    <div class="form-row mb-4">
                        <div class="col-md-3">
                            <h5>ARRIVAL</h5>
                        </div>
                        <div class="mb-2">
                            <input type="date" name="dest_date" class="form-control" required>
                        </div>
                        <div class="mb-2">
                            <input type="time" name="dest_time" class="form-control" required>
                        </div>
                    </div>
                    <div class="col-12 d-flex justify-content-center">
                        <div class="col-8">
                            <div class="form-group mb-2">
                                <select class="form-select" name="dep_city">
                                    <option value="" selected hidden>--From</option>
                                    <option value="">Manila</option>
                                    <option value="">Cebu</option>
                                    <option value="">Davao</option>
                                </select>
                            </div>
                            <div class="form-group mb-2">
                                <select class="form-select" name="arr_city">
                                    <option value="" selected hidden>--To</option>
                                    <option value="">Manila</option>
                                    <option value="">Cebu</option>
                                    <option value="">Davao</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 d-flex justify-content-center">
                        <div class="col-8">
                            <div class="form-group mb-2">
                                <label for="dura">Duration</label>
                                <input type="text" class="form-control" name="dura" id="dura" required />
                            </div>
                            <div class="form-group mb-2">
                                <label for="price">Price</label>
                                <input type="number" class="form-control" name="price" id="price" required />
                            </div>
                        </div>
                    </div>
                    <div class="col-12 mt-3">
                        <select class="form-select" name="arr_city">
                            <option value="" selected hidden>--Select Airline</option>
                            <option value="">Manila</option>
                            <option value="">Cebu</option>
                            <option value="">Davao</option>
                        </select>
                        <div class="text-center">
                            <button name="signup_submit" type="submit" class="btn btn-lg btn-success mt-3">
                                <i class="bi-arrow-right-square"></i> Proceed
                            </button>
                        </div>
                    </div>
                </form>
            </div>
            <div class="col-2"></div>
        </div>
    </div>
</body>

</html>
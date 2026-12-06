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

        .main-section {
            width: 100%;
            margin: 0 auto;
            text-align:
                center;
        }

        .dashbord {
            width: 23%;
            display:
                inline-block;
            background-color: #14495E;
            color: #fff;
        }

        .icon-section p {
            margin: 0px;
            font-size:
                20px;
            padding-bottom:
                10px;
            height: 60px;
        }

        .detail-section {
            background-color:
                #2F4254;
            padding:
                5px 0px;
        }

        .dashbord .detail-section:hover {
            background-color:
                #5a5a5a;
            cursor:
                pointer;
        }

        .detail-section a {
            color: #fff;
            text-decoration:
                none;
        }

        .dashbord-green .icon-section,
        .dashbord-green .icon-section i {
            background-color:
                #16A085;
        }

        .dashbord-green .detail-section {
            background-color:
                #149077;
        }

        .dashbord-blue .icon-section,
        .dashbord-blue .icon-section i {
            background-color:
                #2980B9;
        }

        .dashbord-blue .detail-section {
            background-color: #2573A6;
        }

        .dashbord-red .icon-section,
        .dashbord-red .icon-section i {
            background-color: #E74C3C;
        }

        .dashbord-red .detail-section {
            background-color: #CF4436;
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
                        <a class="nav-link text-white border-white border-bottom" href="{{ route('admin/index') }}">
                            <h5 class="m-0"> Dashboard</h5>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-white" href="{{ route('admin/add_flight') }}">
                            <h5> Add Flight</h5>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-white" href="{{ route('admin/list_flights') }}">
                            <h5> List Flights</h5>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-white" href="{{ route('admin/airlines') }}">
                            <h5> Manage Airlines</h5>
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

    <div class="container p-0">
        <p class="text-white fs-1 mt-4">DASHBOARD</p>
        <div class="main-section">
            <div class="dashbord rounded shadow">
                <div class="icon-section rounded bg-success fs-5">
                    <i class="fa fa-users" aria-hidden="true"></i><br>
                    Total Passengers
                    <p class="fs-3">7</p>
                </div>
            </div>
            <div class="dashbord rounded shadow dashbord-green">
                <div class="icon-section rounded bg-warning fs-5">
                    <i class="fa fa-money" aria-hidden="true"></i><br>
                    Amount
                    <p class="fs-3">P5710</p>
                </div>
            </div>
            <div class="dashbord rounded shadow dashbord-red">
                <div class="icon-section rounded fs-5">
                    <i class="fa fa-plane" aria-hidden="true"></i><br>
                    Flights
                    <p class="fs-3">21</p>
                </div>
            </div>
            <div class="dashbord rounded shadow dashbord-blue">
                <div class="icon-section rounded fs-5">
                    <i class="fa fa-plane fa-rotate-180" aria-hidden="true"></i><br>
                    Available Airlines
                    <p class="fs-3">11</p>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid px-5">
        <div class="card mt-4" id="flight">
            <div class="card-body">
                <div class="btn-group bg-black float-end">
                    <button type="button" class="btn fw-semibold text-white dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false"><span class="bi-filter"></span></a>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="#flight">Today's Flights</a></li>
                        <li><a class="dropdown-item" href="#issue">Today's flight issues</a></li>
                        <li><a class="dropdown-item" href="#dep">Flights departed today</a></li>
                        <li><a class="dropdown-item" href="#arr">Flights arrived today</a></li>
                    </ul>
                </div>
                <p class="text-secondary fs-1">Today's Flights</p>
                <div class="table-responsive">
                    <table class="table-sm table table-hover">
                        <thead class="thead-dark">
                            <tr>
                                <th scope="col">#</th>
                                <th scope="col">Arrival</th>
                                <th scope="col">Departure</th>
                                <th scope="col">Destination</th>
                                <th scope="col">Source</th>
                                <th scope="col">Airlines</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>23</td>
                                <td>2023-05-26 00:00:00</td>
                                <td>2023-05-25 00:00:00</td>
                                <td>Manila</td>
                                <td>Davao</td>
                                <td>Cebu Pacific</td>
                                <td>

                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid px-5">
        <div class="card mt-4" id="issue">
            <div class="card-body">
                <div class="btn-group bg-black float-end">
                    <button type="button" class="btn fw-semibold text-white dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false"><span class="bi-filter"></span></a>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="#flight">Today's Flights</a></li>
                        <li><a class="dropdown-item" href="#issue">Today's flight issues</a></li>
                        <li><a class="dropdown-item" href="#dep">Flights departed today</a></li>
                        <li><a class="dropdown-item" href="#arr">Flights arrived today</a></li>
                    </ul>
                </div>
                <p class="text-secondary fs-1">Today's Flight Issues</p>
                <div class="table-responsive">
                    <table class="table-sm table table-hover">
                        <thead class="thead-dark">
                            <tr>
                                <th scope="col">#</th>
                                <th scope="col">Arrival</th>
                                <th scope="col">Departure</th>
                                <th scope="col">Destination</th>
                                <th scope="col">Source</th>
                                <th scope="col">Airlines</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>23</td>
                                <td>2023-05-26 00:00:00</td>
                                <td>2023-05-25 00:00:00</td>
                                <td>Manila</td>
                                <td>Davao</td>
                                <td>Cebu Pacific</td>
                                <td>

                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid px-5">
        <div class="card mt-4" id="dep">
            <div class="card-body">
                <div class="btn-group bg-black float-end">
                    <button type="button" class="btn fw-semibold text-white dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false"><span class="bi-filter"></span></a>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="#flight">Today's Flights</a></li>
                        <li><a class="dropdown-item" href="#issue">Today's flight issues</a></li>
                        <li><a class="dropdown-item" href="#dep">Flights departed today</a></li>
                        <li><a class="dropdown-item" href="#arr">Flights arrived today</a></li>
                    </ul>
                </div>
                <p class="text-secondary fs-1">Flights Departed Today</p>
                <div class="table-responsive">
                    <table class="table-sm table table-hover">
                        <thead class="thead-dark">
                            <tr>
                                <th scope="col">#</th>
                                <th scope="col">Arrival</th>
                                <th scope="col">Departure</th>
                                <th scope="col">Destination</th>
                                <th scope="col">Source</th>
                                <th scope="col">Airlines</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>23</td>
                                <td>2023-05-26 00:00:00</td>
                                <td>2023-05-25 00:00:00</td>
                                <td>Manila</td>
                                <td>Davao</td>
                                <td>Cebu Pacific</td>
                                <td>

                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid px-5">
        <div class="card mt-4" id="arr">
            <div class="card-body">
                <div class="btn-group bg-black float-end">
                    <button type="button" class="btn fw-semibold text-white dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false"><span class="bi-filter"></span></a>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="#flight">Today's Flights</a></li>
                        <li><a class="dropdown-item" href="#issue">Today's flight issues</a></li>
                        <li><a class="dropdown-item" href="#dep">Flights departed today</a></li>
                        <li><a class="dropdown-item" href="#arr">Flights arrived today</a></li>
                    </ul>
                </div>
                <p class="text-secondary fs-1">Flights Arrived Today</p>
                <div class="table-responsive">
                    <table class="table-sm table table-hover">
                        <thead class="thead-dark">
                            <tr>
                                <th scope="col">#</th>
                                <th scope="col">Arrival</th>
                                <th scope="col">Departure</th>
                                <th scope="col">Destination</th>
                                <th scope="col">Source</th>
                                <th scope="col">Airlines</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>23</td>
                                <td>2023-05-26 00:00:00</td>
                                <td>2023-05-25 00:00:00</td>
                                <td>Manila</td>
                                <td>Davao</td>
                                <td>Cebu Pacific</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

</body>

</html>
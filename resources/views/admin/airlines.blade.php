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
            padding:
                0px 5px;
        }

        .dashbord {
            width: 23%;
            display:
                inline-block;
            background-color: #14495E;
            color: #fff;
            margin-top:
                50px;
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
                        <a class="nav-link text-white" href="{{ route('admin/index') }}">
                            <h5> Dashboard</h5>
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
                        <a class="nav-link text-white border-white border-bottom" href="{{ route('admin/airlines') }}">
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
        <p class="text-white fs-1">AIRLINES LIST</p>
        <div class="table-responsive">
            <table class="table table-hover shadow bg-body text-dark">
                <thead>
                    <tr>
                        <th class="text-center">ID</th>
                        <th>Name</th>
                        <th>Seats</th>
                        <th class="col-2 text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($airlines as $airline)
                    <tr>
                        <td class="text-center">{{ $airline->airline_id }}</td>
                        <td>{{ $airline->name }}</td>
                        <td>{{ $airline->seats }}</td>
                        <td class="col-2 text-center">
                            <a href="#" class="btn btn-primary btn-md"><span class="bi-pencil-fill"></span></a>
                            <a href="#" class="btn btn-danger btn-md"><span class="bi-trash-fill"></span></a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

</body>

</html>
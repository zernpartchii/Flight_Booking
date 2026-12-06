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

        .quantity-select .entry.value-minus {
            margin-left: 0;
        }

        .value-minus,
        .value-plus {
            height: 40px;
            line-height: 24px;
            width: 40px;
            margin-right: 3px;
            display: inline-block;
            cursor: pointer;
            position: relative;
            font-size: 18px;
            color: #fff;
            text-align: center;
            /* -webkit-user-select: none;
            -moz-user-select: none; */
            border: 1px solid #b2b2b2;
            vertical-align: bottom;
        }

        .value {
            cursor: default;
            width: 40px;
            height: 33px;
            color: #000;
            line-height: 24px;
            border: 1px solid #E5E5E5;
            background-color: #fff;
            text-align: center;
            display: inline-block;
            margin-right: 3px;
            padding-top: 7px;
        }

        .quantity-select .entry.value-minus:hover,
        .quantity-select .entry.value-plus:hover {
            background: rgba(0, 0, 0, 0.6);
            ;
        }

        .value-minus,
        .value-plus {
            height: 40px;
            line-height: 24px;
            width: 40px;
            margin-right: 3px;
            display: inline-block;
            cursor: pointer;
            position: relative;
            font-size: 18px;
            text-align: center;
            /* -webkit-user-select: none;
            -moz-user-select: none; */
            border: 1px solid #b2b2b2;
            vertical-align: bottom;
        }

        .quantity-select .entry.value-minus:before,
        .quantity-select .entry.value-plus:before {
            content: "";
            width: 13px;
            height: 2px;
            background: #fff;
            left: 50%;
            margin-left: -7px;
            top: 50%;
            margin-top: -0.5px;
            position: absolute;
        }

        .quantity-select .entry.value-plus:after {
            content: "";
            height: 13px;
            width: 2px;
            background: #fff;
            left: 50%;
            margin-left: -1.4px;
            top: 50%;
            margin-top: -6.2px;
            position: absolute;
        }
    </style>

    <style>
        .intro {
            width: 100%;
            background: #fff;
            z-index: 1
        }

        .intro_background {
            top: -128px;
            left: 0;
            width: 100%;
            height: 20px;
            background-repeat: no-repeat;
            background-size: cover;
            background-position: center center
        }

        .intro_container {
            width: 100%;
            border-bottom: solid 2px #e4e6e8;
            padding-top: 142px;
            padding-bottom: 121px
        }

        .intro_icon {
            width: 70px;
            height: 71px
        }

        .intro_icon img {
            max-width: 100%
        }

        .intro_content {
            padding-left: 28px
        }

        .intro_title {
            font-family: 'Oswald', sans-serif;
            font-size: 18px;
            color: #181818;
            font-weight: 400
        }

        .destinations {
            width: 100%;
            background: #fff;
            padding-top: 115px;
            padding-bottom: 116px
        }

        div.card {
            -webkit-transition: 0.4s ease;
            transition: 0.4s ease;
            box-shadow: 0 4px 8px 0 rgba(0, 0, 0, 0.2), 0 6px 20px 0 rgba(0, 0, 0, 0.19);
        }

        .col-lg-6:hover div.card {
            -webkit-transform: scale(1.08);
            transform: scale(0.89);
        }

        .card {
            width: 100%;
            height: 200px;
            border-top-left-radius: 2px;
            border-top-right-radius: 2px;
            display: block;
            overflow: hidden;
        }

        .card img {
            width: 100%;
            height: 370px;
            object-fit: cover;
            transition: all .25s ease;
        }

        .resp-tabs-list {
            list-style: none;
            padding: 15px 0px;
            margin: 0 auto;
            text-align: center;
            /* background: rgb(33, 150, 243); */
            background: rgb(78 103 114);
        }

        .resp-tab-item {
            font-size: 1.1em;
            font-weight: 500;
            cursor: pointer;
            display: inline-block;
            margin: 0;
            text-align: center;
            list-style: none;
            outline: none;
            -webkit-transition: all 0.3s;
            -moz-transition: all 0.3s;
            -ms-transition: all 0.3s;
            -o-transition: all 0.3s;
            transition: all 0.3s;
            text-transform: uppercase;
            margin: 0 1.2em 0;
            color: #b1b1b1;
            padding: 7px 15px;
        }

        .resp-tab-active {
            color: #fff;
        }

        .resp-tabs-container {
            padding: 0px;
            clear: left;
        }

        h2.resp-accordion {
            cursor: pointer;
            padding: 5px;
            display: none;
        }

        .resp-tab-content {
            display: none;
        }

        .resp-content-active,
        .resp-accordion-active {
            display: block;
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
                        <a class="nav-link text-white border-white border-bottom" href="{{ route('user/index') }}">
                            <h5 class="m-0"> Home</h5>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-white" href="{{ route('user/my_flight') }}">
                            <h5 class="m-0"> My Flights</h5>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-white" href="{{ route('user/tickets') }}">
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
    
    <div class="container-fluid">
        <div class="container d-flex justify-content-center p-0">
            <div class="d-block w-100">
                <h1 class="text-light brand mt-2 text-center">
                    <img src="{{url('assets/images/airtic.png')}}" height="105px" width="105px" alt="">
                    Flight Booking
                </h1>
                <div class="bg-info">
                    <ul class="resp-tabs-list">
                        <li class="resp-tab-item me-5 text-white Round-Trip">
                            <div id="trip">Round Trip</div>
                        </li>
                        <li class="resp-tab-item ms-5 One-way">
                            <div id="way">One way</div>
                        </li>
                    </ul>
                    <div class="bg-black-subtle py-3" style="background: rgba(3, 3, 3, 0.57);">
                        <form method="POST" action="">
                            <div class="col-12 d-flex justify-content-evenly">
                                <div class="col-5 form-group mt-3">
                                    <h5 style="color: rgba(255, 255, 255, 0.767);">From</h5>
                                    <select class="form-select" name="dep_city">
                                        <option value="" selected hidden>--Departure</option>
                                        <option value="">Manila</option>
                                        <option value="">Cebu</option>
                                        <option value="">Davao</option>
                                    </select>
                                </div>
                                <div class="col-5 form-group mt-3">
                                    <h5 style="color: rgba(255, 255, 255, 0.767);">To</h5>
                                    <select class="form-select" name="arr_city">
                                        <option value="" selected hidden>--Arrival</option>
                                        <option value="">Manila</option>
                                        <option value="">Cebu</option>
                                        <option value="">Davao</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-12 d-flex justify-content-evenly">
                                <div class="form-group col-3 mt-3">
                                    <h5 style="color: rgba(255, 255, 255, 0.767);">Depart</h5>
                                    <input class="form-control" name="dep_date" type="date" onfocus="this.value = '';" onblur="if (this.value == '') {this.value = 'mm/dd/yyyy';}" required="">
                                </div>
                                <div class="form-group col-3 mt-3" id="return">
                                    <h5 style="color: rgba(255, 255, 255, 0.767);">Return</h5>
                                    <input class="form-control" name="ret_date" type="date" onfocus="this.value = '';" onblur="if (this.value == '') {this.value = 'mm/dd/yyyy';}" required="">
                                </div>
                                <div class="form-group col-3 mt-3">
                                    <h5 style="color: rgba(255, 255, 255, 0.767);">Class</h5>
                                    <select id="w3_country1" class="form-select" name="f_class" onchange="change_country(this.value)" class="frm-field required">
                                        <option value="E">Economy</option>
                                        <option value="B">Business</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-12 d-flex justify-content-evenly align-items-center mt-4">
                                <div class="col-4 numofppl">
                                    <div class="adults">
                                        <h3 style="color: rgba(255, 255, 255, 0.767);">Passenger</h3>
                                        <div class="quantity">
                                            <div class="quantity-select">
                                                <div class="entry value-minus">&nbsp;</div>
                                                <div class="entry value"><span>1</span></div>
                                                <input type="hidden" name="passengers" class="input_val" value="1">
                                                <div class="entry value-plus active">&nbsp;</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <button type="submit" class="btn btn-lg btn-success" name="search">Search Flights</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <div class="container intro">
            <div class="intro_background" style="background-image:url(images/intro.png)"></div>
            <div class="container">
                <div class="row">
                    <div class="col">
                        <div class="intro_container">
                            <div class="row">
                                <!-- Intro Item -->
                                <div class="col-lg-4  intro_col">
                                    <div class="intro_item d-flex flex-row align-items-end justify-content-start">
                                        <div class="intro_icon"><img src="assets/images/beach.svg" alt=""></div>
                                        <div class="intro_content">
                                            <div class="intro_title">Top Destinations</div>
                                            <div class="intro_subtitle">
                                                <p>What's on your travel bucket list?</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Intro Item -->
                                <div class="col-lg-4 intro_col">
                                    <div class="intro_item d-flex flex-row align-items-end justify-content-start">
                                        <div class="intro_icon"><img src="assets/images/wallet.svg" alt=""></div>
                                        <div class="intro_content">
                                            <div class="intro_title">The Best Prices</div>
                                            <div class="intro_subtitle"><!-- log on to freeprojectscodes.com for more projects -->
                                                <p>Visit your favourite places at a reasonable price</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Intro Item -->
                                <div class="col-lg-4 intro_col">
                                    <div class="intro_item d-flex flex-row align-items-end justify-content-start">
                                        <div class="intro_icon"><img src="assets/images/suitcase.svg" alt=""></div>
                                        <div class="intro_content">
                                            <div class="intro_title">Amazing Services</div>
                                            <div class="intro_subtitle">
                                                <p>Great interactions begin with knowing your customers wants and needs.</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div><!-- log on to freeprojectscodes.com for more projects -->
                </div>
            </div>
        </div>
        <script>
            $('.value-plus').on('click', function() {
                var divUpd = $(this).parent().find('.value'),
                    newVal = parseInt(divUpd.text(), 10) + 1;
                divUpd.text(newVal);
                $('.input_val').val(newVal);
            });

            $('.value-minus').on('click', function() {
                var divUpd = $(this).parent().find('.value'),
                    newVal = parseInt(divUpd.text(), 10) - 1;
                if (newVal >= 1) {
                    divUpd.text(newVal);
                    $('.input_val').val(newVal);
                }
            });

            $('.Round-Trip').on('click', function() {
                document.getElementById('return').style.display = "inline";
                document.getElementById('trip').style.color = "#fff";
                document.getElementById('way').style.color = "#b1b1b1";
            });
            $('.One-way').on('click', function() {
                document.getElementById('return').style.display = "none";
                document.getElementById('way').style.color = "#fff";
                document.getElementById('trip').style.color = "#b1b1b1";
            });
        </script>
        <footer>
            <em>
                <h5 class="text-light text-center p-0 brand mt-5">
                    <img src="{{url('assets/images/airtic.png')}}" height="40px" width="40px" alt="">
                    Flight Booking
                </h5>
            </em>
            <p class="text-light text-center">&copy; <?php echo date('Y') ?></p>
        </footer>
    </div>
</body>

</html>
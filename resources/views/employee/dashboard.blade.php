

@extends('layouts/layoutMaster')



@section('title', __('dashboard.page_title'))



@include('layouts.all')



@section('content')

<style>

    .leaflet-map {

        width: 100%;

        height: 120vh; /* This will make the map take up the full height of the viewport */

    }

</style>



<h1>

  {{ __('dashboard.welcome', ['name' => Auth::guard('user')->user()->name]) }}  

</h1> 



<div class="col-12">

  <div class="card mb-4">

    <h5 class="card-header">

      <div class="row">

        <div class="col-xl-9 col-lg-9 col-md-9">

          {{ __('dashboard.map_of_communities') }}

        </div>

        <div class="col-xl-3 col-lg-3 col-md-3">

          <fieldset class="form-group">

            <button class="btn btn-dark" id="clearFiltersButton">

              <i class='fa-solid fa-eraser'></i>

                {{ __('dashboard.clear_filters') }}

            </button>

          </fieldset>

        </div>

        <!--@if(Auth::guard('user')->user()->user_type_id == 1)-->

        <!--<div class="col-xl-3 col-lg-3 col-md-3">-->

        <!--  <fieldset class="form-group">-->

        <!--    <button class="btn btn-dark" id="exportSVGButton">-->

        <!--      <i class='fa-solid fa-eraser'></i>-->

        <!--        {{ __('dashboard.export_svg') }}-->

        <!--    </button>-->

        <!--  </fieldset>-->

        <!--</div>-->

        <!--@endif-->

      </div>

    </h5>

    <div class="card-body">

      <form method="POST" enctype='multipart/form-data' id="communityFilterMapForm">

        @csrf

        <div class="card-body">

          <div class="row">

            <div class="col-xl-3 col-lg-3 col-md-3">

              <fieldset class="form-group">

                <select name="communities[]" class="selectpicker form-control" 

                data-live-search="true" id="filterByCommunity" multiple>

                  <option disabled selected>{{ __('dashboard.filter_by_community') }}</option>

                  @foreach($communities as $community)

                  <option value="{{$community->id}}">

                    {{ app()->getLocale() === 'ar'
                        ? ($community->arabic_name ?: $community->english_name)
                        : $community->english_name }}

                  </option>

                  @endforeach

                </select> 

              </fieldset>

            </div>

            <div class="col-xl-3 col-lg-3 col-md-3">

              <fieldset class="form-group">

                <select name="regions[]" class="selectpicker form-control" 

                data-live-search="true" id="filterByRegion" multiple>

                  <option disabled selected>{{ __('dashboard.filter_by_regions') }}</option>

                  @foreach($regions as $region)

                  <option value="{{$region->id}}">

                    {{ app()->getLocale() === 'ar'
                        ? ($region->arabic_name ?: $region->english_name)
                        : $region->english_name }}

                  </option>

                  @endforeach

                </select> 

              </fieldset>

            </div>

            <div class="col-xl-3 col-lg-3 col-md-3">

              <fieldset class="form-group">

                <select name="sub_regions[]" class="selectpicker form-control" 

                data-live-search="true" multiple>

                  <option disabled selected>{{ __('dashboard.filter_by_sub_regions') }}</option>

                  @foreach($subregions as $subregion)

                  <option value="{{$subregion->id}}">

                    {{ app()->getLocale() === 'ar'
                        ? ($subregion->arabic_name ?: $subregion->english_name)
                        : $subregion->english_name }}

                  </option>

                  @endforeach

                </select> 

              </fieldset>

            </div>

            <div class="col-xl-3 col-lg-3 col-md-3">

              <fieldset class="form-group">

                <select name="bedouin_fallah[]" class="selectpicker form-control" 

                data-live-search="true" multiple>

                  <option disabled selected>{{ __('dashboard.filter_by_bedouin_fallah') }}</option>

                  <option value="bedouin">{{ __('dashboard.bedouin') }}</option>

                  <option value="fallah">{{ __('dashboard.fallah') }}</option>

                </select> 

              </fieldset>

            </div>

          </div>

          <br>

          <div class="row">

            <div class="col-xl-3 col-lg-3 col-md-3">

              <fieldset class="form-group">

                <select name="services[]"

                  class="selectpicker form-control" 

                  data-live-search="true" multiple>

                  <option disabled selected>{{ __('dashboard.filter_by_services') }}</option>

                  @foreach($services as $service)

                    <option value="{{$service->id}}">

                      {{$service->service_name}}

                    </option>

                  @endforeach

                </select> 

              </fieldset>

            </div>

            <div class="col-xl-3 col-lg-3 col-md-3">

              <fieldset class="form-group">

                <select name="years[]" class="selectpicker form-control" 

                  data-live-search="true" multiple>

                  <option disabled selected>{{ __('dashboard.filter_by_service_year') }}</option>

                  @php

                    $startYear = 2010; // C

                    $currentYear = date("Y");

                  @endphp

                  @for ($year = $currentYear; $year >= $startYear; $year--)

                    <option value="{{ $year }}">{{ $year }}</option>

                  @endfor

                </select> 

              </fieldset>

            </div>

            <div class="col-xl-3 col-lg-3 col-md-3">

              <fieldset class="form-group">

                <select name="statuses[]" class="selectpicker form-control" 

                data-live-search="true" multiple>

                  <option disabled selected>{{ __('dashboard.filter_by_community_statuses') }}</option>

                  @foreach($statuses as $status)

                  <option value="{{$status->id}}">

                    {{$status->name}}

                  </option>

                  @endforeach

                </select> 

              </fieldset>

            </div>

            <div class="col-xl-3 col-lg-3 col-md-3">

              <fieldset class="form-group">

                <select name="system_types[]"

                  class="selectpicker form-control" 

                  data-live-search="true" multiple>

                  <option disabled selected>{{ __('dashboard.filter_by_system_types') }}</option>

                  @foreach($energySystemTypes as $energySystemType)

                    <option value="{{$energySystemType->id}}">

                      {{$energySystemType->name}}

                    </option>

                  @endforeach

                </select> 

              </fieldset>

            </div>

          </div><br> 

          <div class="row">

            <div class="col-xl-3 col-lg-3 col-md-3">

              <fieldset class="form-group">

                <select name="donors[]" class="selectpicker form-control" 

                  data-live-search="true" multiple>

                  <option disabled selected>{{ __('dashboard.filter_by_donors') }}</option>

                  @foreach($donors as $donor)

                    <option value="{{$donor->id}}">

                      {{$donor->donor_name}}

                    </option>

                  @endforeach

                </select> 

              </fieldset>

            </div> 

            <div class="col-xl-3 col-lg-3 col-md-3">

              <fieldset class="form-group">

                <select name="incidents[]" class="selectpicker form-control" 

                data-live-search="true" multiple>

                  <option disabled selected>{{ __('dashboard.filter_by_incidents') }}</option>

                  <option value="mg">MG</option>

                  <option value="fbs">FBS</option>

                  <option value="water">{{ __('dashboard.water') }}</option>

                  <option value="internet">{{ __('dashboard.internet') }}</option>

                </select> 

              </fieldset>

            </div>

            <div class="col-xl-3 col-lg-3 col-md-3">

              <fieldset class="form-group">

                <button class="btn btn-info" id="communityFilterMapButton" type="button">

                  <i class='fa-solid fa-map'></i>

                  {{ __('dashboard.view_filtered_map') }}

                </button>

              </fieldset>

            </div>

          </div>

        </div>

      </form>
      
            <div class="row">
        <div class="col-xl-9 col-lg-9 col-md-12">
          <div class="leaflet-map" id="layerControl1"></div>
          <div class="leaflet-map" id="clearMapControl" style="display:none"></div>
          <div class="leaflet-map" id="layerControlFilter" style="display:none"></div>
        </div>
        <div class="col-xl-3 col-lg-3 col-md-12">
          <div class="card h-100">
            <div class="card-header">
              <h6 class="mb-0">{{ __('dashboard.forecast_information') }}</h6>
            </div>
            <div class="card-body p-2" id="weatherSidebar">
              <ul class="list-unstyled mb-0" id="weatherList"></ul>
            </div>
          </div>
        </div>
      </div>

      
    </div>

  </div>

</div>



<h4>
  {{ __('dashboard.active_services_users') }}
  <span style="font-size:15px"><a href="{{ url('all-active') }}" target="_blank">{{ __('dashboard.view_details') }}</a></span>
</h4>

@include('shared.summary')



<!-- Cumulative Sum Energy -->

<div class="row mb-4"> 

  <div class="col-md-12 col-lg-12">

    <div class="card">

        <div class="card-header">

            <h5><i class="menu-icon tf-icons bx bx-lg bx-bulb text-warning"></i>

              {{ __('dashboard.communities_by_year_energy') }}</h5>

        </div>

        <div class="card-body">

            <div id="energyCumulativeSum"></div>

        </div>

    </div>

  </div>

</div>

<!-- <div class="row mb-4">

  <div class="col-md-12 col-lg-12">

    <div class="card">

        <div class="card-header">

            <h5>Number of communities vs. Initial Service year (energy)</h5>

        </div>

        <div class="card-body">

            <div id="initialCommunityChart"></div>

        </div>

    </div>

  </div>

</div> -->

<div class="row mb-4">

  <div class="col-md-12 col-lg-12">

    <div class="card">

        <div class="card-header">

        

          <h5> <i class="menu-icon tf-icons bx bx-lg bx-droplet text-info"></i>

            {{ __('dashboard.communities_by_year_water') }}</h5>

        </div>

        <div class="card-body">

            <div id="initialYearCommunityChartWater"></div>

        </div>

    </div>

  </div>

</div>

<div class="row mb-4">

  <div class="col-md-12 col-lg-12">

    <div class="card">

        <div class="card-header">

            <h5><i class="menu-icon tf-icons bx bx-lg bx-wifi text-success"></i>

              {{ __('dashboard.communities_by_year_internet') }}</h5>

        </div>

        <div class="card-body">

            <div id="initialYearCommunityChartInternet"></div>

        </div>

    </div> 

  </div>

</div>

<div class="row mb-4">

  <div class="col-md-12 col-lg-12">

    <div class="card">

        <div class="card-header">

            <h5><i class="menu-icon tf-icons bx bx-lg bx-camera text-danger"></i>

              {{ __('dashboard.communities_by_date_camera') }}</h5>

        </div>

        <div class="card-body">

            <div id="installationCommunityChartCamera"></div>

        </div>

    </div>

  </div>

</div>



  <!-- Masafer Yatta-->

<div class="card mb-4">

  <div class="card-header">

    <h3 class="mb-2 pt-4 pb-1">{{ __('dashboard.masafer_yatta') }}</h3>

  </div>

  <div class="card-body">

    <div class="row">

      <div class="col-lg-3 col-md-6 col-12 mb-4">

        <div class="row align-items-end">

            <div class="col-6">

                <h4 class=" text-primary mb-2 pt-4 pb-1">{{$communitiesMasafersCount}}</h4>

                <span class="d-block mb-4 text-nowrap">{{ __('dashboard.communities') }}</span>

            </div>

            <div class="col-6">

                <i class="bx bx-home me-1 bx-lg text-primary"></i>

            </div>

        </div>

      </div>



      <div class="col-lg-3 col-md-6 col-12 mb-4">

        <div class="row align-items-end">

          <div class="col-6">

            <h4 class=" text-primary mb-2 pt-4 pb-1">{{$countHouseholds}}</h4>

            <span class="d-block mb-4 text-nowrap">{{ __('dashboard.households') }}</span>

          </div>

          <div class="col-6">

            <i class="bx bx-user me-1 bx-lg text-warning"></i>

          </div>

        </div>

      </div>



      <div class="col-lg-3 col-md-6 col-12 mb-4">

        <div class="row align-items-end">

          <div class="col-6">

            <h4 class=" text-primary mb-2 pt-4 pb-1">{{$countEnergyUsers}}</h4>

            <span class="d-block mb-4 text-nowrap">{{ __('dashboard.energy_users') }}</span>

          </div>

          <div class="col-6">

            <i class="bx bx-user-check me-1 bx-lg text-danger"></i>

          </div>

        </div>

      </div>



      <div class="col-lg-3 col-md-6 col-12 mb-4">

        <div class="row align-items-end">

          <div class="col-6">

            <h4 class=" text-primary mb-2 pt-4 pb-1">{{$countMgSystem->count()}}</h4>

            <span class="d-block mb-4 text-nowrap">{{ __('dashboard.mg_systems') }}</span>

          </div>

          <div class="col-6">

            <i class="bx bx-grid me-1 bx-lg text-success"></i>

          </div>

        </div>

      </div>



    </div>



    <div class="row">

      <div class="col-lg-3 col-md-6 col-12 mb-4">

        <div class="row align-items-end">

          <div class="col-6">

            <h4 class=" text-primary mb-2 pt-4 pb-1">{{$countFbsSystem->count()}}</h4>

            <span class="d-block mb-4 text-nowrap">{{ __('dashboard.fbs_systems') }}</span>

          </div>

          <div class="col-6">

            <i class="bx bx-sun me-1 bx-lg text-dark"></i>

          </div>

        </div>

      </div>



      <div class="col-lg-3 col-md-6 col-12 mb-4">

        <div class="row align-items-end">

          <div class="col-6">

            <h4 class=" text-primary mb-2 pt-4 pb-1">{{$countH2oUsers}}</h4>

            <span class="d-block mb-4 text-nowrap">{{ __('dashboard.h2o_users') }}</span>

          </div>

          <div class="col-6">

            <i class="bx bx-droplet me-1 bx-lg text-info"></i>

          </div>

        </div>

      </div>

      <div class="col-lg-3 col-md-6 col-12 mb-4">

        <div class="row align-items-end">

            <div class="col-6">

                <h4 class=" text-primary mb-2 pt-4 pb-1">{{$countInternetUsers}}</h4>

                <span class="d-block mb-4 text-nowrap">{{ __('dashboard.internet_holders') }}</span>

            </div>

            <div class="col-6">

                <i class="bx bx-wifi me-1 bx-lg text-light"></i>

            </div>

        </div>

      </div>

    </div>



  </div>

</div>



@include('employee.incident_details') 

  <div class="row mb-4">

    <div class="col-md-12 col-lg-12">

      <div class="col-xl-12 col-lg-12 col-md-12">

        <div class="panel panel-primary">

          <div class="panel-body" >

            <div id="incidentsMgChart" style="height:400px;">

            </div>

          </div>

        </div>

      </div>

    </div>

  </div>

</div>





<script type="module">

  const currentLocale = @json(app()->getLocale());
  const mapLabels = {
    street: @json(__('dashboard.street')),
    watercolor: @json(__('dashboard.watercolor')),
    cities: @json(__('dashboard.cities'))
  };

  function getCommunityName(community) {
    return currentLocale === 'ar'
      ? (community.arabic_name || community.english_name || '')
      : (community.english_name || community.arabic_name || '');
  }


  const street = L.tileLayer('https://{s}.tile.osm.org/{z}/{x}/{y}.png', {

    attribution: 'Map data &copy; <a href="https://www.openstreetmap.org/">OpenStreetMap</a>',

    maxZoom: 18

  }),

  watercolor = L.tileLayer('http://tile.stamen.com/watercolor/{z}/{x}/{y}.jpg', {

    attribution: 'Map data &copy; <a href="https://www.openstreetmap.org/">OpenStreetMap</a>',

    maxZoom: 18

  });



  var firstMap = $("#layerControl1");

  var clearMap = $("#clearMapControl");

  var filteredMap = $("#layerControlFilter");

//   var mapInstance;



//   // Function to initialize the map

//   function initializeMap() {

    

//     mapInstance = L.map('layerControl1', {

//       center: [32.2428238, 35.494258],

//       zoom: 10,

//       layers: [street]

//     });

//   }



//   // Function to clear the map

//   function mapClear() {

//     if (mapInstance) {

//       mapInstance.remove(); // Remove the map instance from the container

//       mapInstance = null; // Set the map instance to null

//     }

//   }



//   // Function to parse URL parameters

// function getParameterByName(name, url) {

//     if (!url) url = window.location.href;

//     name = name.replace(/[\[\]]/g, "\\$&");

//     var regex = new RegExp("[?&]" + name + "(=([^&#]*)|&|#|$)"),

//         results = regex.exec(url);

//     if (!results) return null;

//     if (!results[2]) return '';

//     return decodeURIComponent(results[2].replace(/\+/g, " "));

// }



//   // Get latitude and longitude from URL parameters

//   var lat = getParameterByName('lat');

//   var lng = getParameterByName('lng');



//   // Check if latitude and longitude are provided

//   if (lat && lng) {

//     if (!mapInstance) {

//         // Initialize the map with the provided latitude and longitude

//         initializeMap();

//     }

//     mapInstance.setView([parseFloat(lat), parseFloat(lng)], 10);

//   } else {

//     if (!mapInstance) {

//         // Initialize the map with default settings

//         initializeMap();

//     }

//   }



  DefaultMapView();



  function DefaultMapView() {

    // view default map

    if (firstMap) {



      filteredMap.css("visibility", "hidden");

      filteredMap.css('display','none');



      clearMap.css("visibility", "hidden");

      clearMap.css('display','none');



      const communities = {!! json_encode($communities) !!};

      const cities = L.layerGroup();



      communities.forEach(community => {



        const { id, latitude, longitude } = community;

        const marker = L.marker([latitude, longitude])
          .bindPopup(getCommunityName(community));

       

        marker.on('click', function() {



          setTimeout(function() {



            var url = window.location.href; 

            var newUrl = url.replace('/home', '');

            url = newUrl + '/community/' + id;

            window.open(url, '_blank');

          }, 2000);

        });



        cities.addLayer(marker);

      });



      const layerControl1 = L.map('layerControl1', {

        center: [32.2428238, 35.494258],

        zoom: 10,

        layers: [street, cities]

      });

      const baseMaps = {
        [mapLabels.street]: street,
        [mapLabels.watercolor]: watercolor
      };

      const overlayMaps = {
        [mapLabels.cities]: cities
      };

      



      MapCommunity(layerControl1, baseMaps, overlayMaps);

    }

  }



  function ClearMapView() {

    

    if (clearMap) {

        // Hide other map elements and show the clearMap

        filteredMap.css("visibility", "hidden");

        filteredMap.css('display', 'none');

        firstMap.css("visibility", "hidden");

        firstMap.css('display', 'none');

        clearMap.css("visibility", "visible");

        clearMap.css('display', 'block');



        // Get the clearMap container element

        const clearMapContainer = document.getElementById('clearMapControl');



        // Remove all child nodes (this effectively clears the existing map)

        while (clearMapContainer.firstChild) {

            clearMapContainer.removeChild(clearMapContainer.firstChild);

        }



        // Create a new map instance in the cleared container

        const communities = {!! json_encode($communities) !!};

        const cities = L.layerGroup();



        communities.forEach(community => {

          

          const { id, latitude, longitude } = community;

          const markerClear = L.marker([latitude, longitude])
            .bindPopup(getCommunityName(community));



          markerClear.on('click', function() {



            setTimeout(function() {



              var url = window.location.href; 

              var newUrl = url.replace('/home', '');

              url = newUrl + '/community/' + id;

              window.open(url, '_blank');

            }, 2000);

          });



          cities.addLayer(markerClear);

        });



        const clearMapControl = L.map('clearMapControl', {

            center: [32.2428238, 35.494258],

            zoom: 10,

            layers: [street, cities]

        });



        const baseMaps = {
          [mapLabels.street]: street,
          [mapLabels.watercolor]: watercolor
        };

        const overlayMaps = {
          [mapLabels.cities]: cities
        };



        MapCommunity(clearMapControl, baseMaps, overlayMaps);

    }

  }





  $('#clearFiltersButton').on('click', function() {



    $('.selectpicker').prop('selectedIndex', 0);

    $('.selectpicker').selectpicker('refresh');

    ClearMapView();

  });



  $('#exportSVGButton').on('click', function() {



    const mapContainer = document.getElementById('layerControl1');



    // Create an SVG element

    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');



    // Get Leaflet map content and render it to the SVG

    const serializer = new XMLSerializer();

    const mapContent = serializer.serializeToString(mapContainer);



    canvg(svg, mapContent, {

        ignoreMouse: true,

        ignoreAnimation: true,

        renderCallback: function () {

            // Convert SVG to Blob and create a download link

            const svgBlob = new Blob([svg.outerHTML], { type: 'image/svg+xml' });

            const link = document.createElement('a');

            link.href = URL.createObjectURL(svgBlob);

            link.download = 'map.svg';

            link.click();

        }

    });

  });



  $('#communityFilterMapButton').on('click', function() {

    event.preventDefault();



    var formData = $("#communityFilterMapForm").serialize();



    console.log(formData);



    $.ajax({

      url: '/filter_map', 

      type: 'GET',

      data: formData,

      processData: false,

      contentType: false,

      success: function (data) {



        if(filteredMap) {



          firstMap.css("visibility", "hidden");

          firstMap.css('display', 'none');



          clearMap.css("visibility", "hidden");

          clearMap.css('display', 'none');



          filteredMap.css("visibility", "visible");

          filteredMap.css('display', 'block');



          var cities = L.layerGroup();

          data.communities.forEach(community => {



            var { id, latitude, longitude } = community;

            var markerFiltered = L.marker([latitude, longitude])
              .bindPopup(getCommunityName(community));



            markerFiltered.on('click', function() {



              setTimeout(function() {



                var url = window.location.href; 

                var newUrl = url.replace('/home', '');

                url = newUrl + '/community/' + id;

                window.open(url, '_blank');

              }, 2000);

            });



            cities.addLayer(markerFiltered);

          });



          const layerControlFiltered = L.map('layerControlFilter', {

            center: [32.2428238, 35.494258],

            zoom: 10,

            layers: [street, cities]

          });

          const baseMapsFiltered = {
            [mapLabels.street]: street,
            [mapLabels.watercolor]: watercolor
          };

          const overlayMapsFiltered = {
            [mapLabels.cities]: cities
          };



          MapCommunityFiltered(layerControlFiltered, baseMapsFiltered, overlayMapsFiltered) 

        }

      },

      error: function (xhr, status, error) {

          // Handle error

          console.error(error);

      }

    });

  });



  function MapCommunity(layerControl1, baseMaps, overlayMaps) {



    L.control.layers(baseMaps, overlayMaps).addTo(layerControl1);

    L.tileLayer('https://c.tile.osm.org/{z}/{x}/{y}.png', {

      attribution: 'Map data &copy; <a href="https://www.openstreetmap.org/">OpenStreetMap</a>',

      maxZoom: 18

    }).addTo(layerControl1);

  }



  function MapCommunityFiltered(layerControlFiltered, baseMapsFiltered, overlayMapsFiltered) {



    L.control.layers(baseMapsFiltered, overlayMapsFiltered).addTo(layerControlFiltered);

    L.tileLayer('https://c.tile.osm.org/{z}/{x}/{y}.png', {

      attribution: 'Map data &copy; <a href="https://www.openstreetmap.org/">OpenStreetMap</a>',

      maxZoom: 18

    }).addTo(layerControlFiltered);

  }



</script>



<script type="text/javascript">



$(function () {
    var water = {!! $cumulativeSumWaterData ?? '[["Year", "Communities"]]' !!};
    var internet = {!! $cumulativeSumInternetData ?? '[["Year", "Communities"]]' !!};
    var cumulativeSum = {!! $cumulativeSum ?? '[["Year", "Communities"]]' !!};
    var camera = {!! $cumulativeSumCameraData ?? '[["Date", "Communities"]]' !!};

    google.charts.load('current', {
        packages: ['bar', 'corechart']
    });

    google.charts.setOnLoadCallback(drawChart);

    function drawChart() {
        var waterData = google.visualization.arrayToDataTable(water);
        var internetData = google.visualization.arrayToDataTable(internet);
        var cameraData = google.visualization.arrayToDataTable(camera);

        var chartWater = new google.charts.Bar(
            document.getElementById('initialYearCommunityChartWater')
        );

        chartWater.draw(waterData);

        var chartInternet = new google.charts.Bar(
            document.getElementById('initialYearCommunityChartInternet')
        );

        chartInternet.draw(internetData);

        var chartCamera = new google.charts.Bar(
            document.getElementById('installationCommunityChartCamera')
        );

        chartCamera.draw(cameraData);
    }
});

</script>



<script type="text/javascript">

  $(function () {

var cumulativeSum = {!! $cumulativeSum ?? '[["Year", "Communities"]]' !!};


    google.charts.load('current', {'packages':['corechart']});

    google.charts.setOnLoadCallback(drawChart);

      

    var options = { 

        curveType: 'function',

        legend: { position: 'bottom' },

        vAxis: {format: '0000'},

        hAxis: {format: '0000'}

      };



    function drawChart() {

        var cumulativeSumEnergyData = google.visualization.arrayToDataTable(cumulativeSum);



        var chartCumulativeSumEnergy = new google.visualization.LineChart

          (document.getElementById('energyCumulativeSum'));

          chartCumulativeSumEnergy.draw(

          cumulativeSumEnergyData, options

        );

    }

  });

</script>



<script type="text/javascript">



  $(function () {



    var analytics = <?php echo $incidentsData; ?>;

    var numberMg = <?php echo $mgIncidentsNumber;?>;



    google.charts.load('current', {'packages':['corechart']});

    google.charts.setOnLoadCallback(drawChart);



    function drawChart() {

      var data = google.visualization.arrayToDataTable(analytics);

      var options = {

        title: @json(__('dashboard.demolition_threat_chart', ['total' => $mgIncidentsNumber])),

        is3D:true,

      };



      var chart = new google.visualization.PieChart(

        document.getElementById('incidentsMgChart'));

      chart.draw(

        data, options

      );



      google.visualization.events.addListener(chart,'select',function() {

        var row = chart.getSelection()[0].row;

        var selected_data=data.getValue(row,0);

        

        $.ajax({

          url: "{{ route('incidentDetails') }}",

          type: 'get',

          data: {

            selected_data: selected_data

          },

          success: function(response) {

            $('#incidentsDetailsModal').modal('toggle');

            $('#incidentsDetailsTitle').html(selected_data);

            $('#contentIncidentsTable').find('tbody').html('');

              response.forEach(refill_table);

              function refill_table(item, index){

                $('#contentIncidentsTable').find('tbody').append('<tr><td>'+item.community+'</td><td>'+item.energy+'</td><td>'+item.incident+'</td><td>'+item.date+'</td></tr>');

              }

          }

        });

      });

    }

    

  });

</script>
<script>
document.addEventListener('DOMContentLoaded', function() {
  const cities = [
    { name: 'Ramallah', displayName: @json(__('dashboard.ramallah')), lat: 31.8948, lon: 35.2034 },
    { name: 'Nablus', displayName: @json(__('dashboard.nablus')), lat: 32.2211, lon: 35.2544 },
    { name: 'Hebron', displayName: @json(__('dashboard.hebron')), lat: 31.5326, lon: 35.0998 },
    { name: 'Bethlehem', displayName: @json(__('dashboard.bethlehem')), lat: 31.7054, lon: 35.2024 },
    { name: 'Gaza', displayName: @json(__('dashboard.gaza')), lat: 31.5, lon: 34.47 },
    { name: 'Jericho', displayName: @json(__('dashboard.jericho')), lat: 31.8569, lon: 35.4507 },
    { name: 'Jenin', displayName: @json(__('dashboard.jenin')), lat: 32.4590, lon: 35.3035 },
    { name: 'Tulkarm', displayName: @json(__('dashboard.tulkarm')), lat: 32.3167, lon: 35.0167 },
    { name: 'Qalqilya', displayName: @json(__('dashboard.qalqilya')), lat: 32.1961, lon: 34.9724 },
    { name: 'Tubas', displayName: @json(__('dashboard.tubas')), lat: 32.32091, lon: 35.36989 }
    
  ];
  const key = '{{ env("Weather_API_Key") }}';
  const weatherLanguage = @json(app()->getLocale() === 'ar' ? 'ar' : 'en');
  const weatherLabels = {
    humidity: @json(__('dashboard.humidity')),
    wind: @json(__('dashboard.wind')),
    noApiKey: @json(__('dashboard.no_api_key')),
    notAvailable: @json(__('dashboard.not_available')),
    error: @json(__('dashboard.error')),
    networkError: @json(__('dashboard.network_error'))
  };
  const weatherList = document.getElementById('weatherList');
  const weatherSidebar = document.getElementById('weatherSidebar');

  if (!weatherList) return;
  weatherList.innerHTML = '';

  function degToCompass(num) {
    if (num === undefined || num === null) return '';
    const val = Math.floor((num / 22.5) + 0.5);
    const arr = ["N","NNE","NE","ENE","E","ESE","SE","SSE","S","SSW","SW","WSW","W","WNW","NW","NNW"];
    return arr[(val % 16)];
  }

  cities.forEach(city => {
    const safeId = city.name.replace(/\s+/g, '_');
    const li = document.createElement('li');
    li.className = 'd-flex justify-content-between align-items-center py-2 border-bottom';
    li.innerHTML = '<div class="d-flex align-items-center"><i id="icon-' + safeId + '" class="" style="width:38px;height:38px;margin-inline-end:8px;display:none"></i><div><strong>' + city.displayName + '</strong><div class="small text-muted" id="desc-' + safeId + '">&nbsp;</div><div class="small text-muted" id="humidity-' + safeId + '"></div><div class="small text-muted" id="wind-' + safeId + '"></div></div></div><div id="val-' + safeId + '">...</div>';
    weatherList.appendChild(li);

    // Fetch current weather from OpenWeatherMap with a retry using country code if needed
    if (!key) {
      document.getElementById('val-' + safeId).innerText = weatherLabels.noApiKey;
      document.getElementById('desc-' + safeId).innerText = '';
      return;
    }

    function fetchWeatherForCoord(coord) {
      const url = 'https://api.openweathermap.org/data/2.5/weather?lat=' + coord.lat + '&lon=' + coord.lon + '&units=metric&lang=' + weatherLanguage + '&appid=' + key;
      fetch(url)
        .then(res => res.json())
        .then(data => {
          if (data && data.main) {
            const temp = Math.round(data.main.temp) + '\u00B0C';
            const desc = (data.weather && data.weather[0]) ? data.weather[0].description : '';
            const icon = (data.weather && data.weather[0]) ? data.weather[0].icon : null;
            document.getElementById('val-' + safeId).innerHTML = '<span>' + temp + '</span>';
            document.getElementById('desc-' + safeId).innerText = desc;
            document.getElementById('humidity-' + safeId).innerText = weatherLabels.humidity + ': ' + (data.main.humidity !== undefined ? data.main.humidity + '%' : weatherLabels.notAvailable);
            const windSpeed = data.wind && (data.wind.speed || data.wind.speed === 0) ? data.wind.speed : '';
            const windDeg = data.wind && (data.wind.deg === 0 || data.wind.deg) ? data.wind.deg : null;
            const windDir = windDeg !== null ? degToCompass(windDeg) : '';
            document.getElementById('wind-' + safeId).innerText = windSpeed !== '' ? (weatherLabels.wind + ': ' + windSpeed + ' m/s ' + (windDir ? windDir : '')) : '';
            if (data.weather && data.weather[0]) {
              const weatherMain = (data.weather[0].main || '').toLowerCase();
              const el = document.getElementById('icon-' + safeId);
              const map = {
                clear: 'fa-sun',
                clouds: 'fa-cloud',
                rain: 'fa-cloud-showers-heavy',
                drizzle: 'fa-cloud-rain',
                thunderstorm: 'fa-bolt',
                snow: 'fa-snowflake',
                mist: 'fa-smog',
                smoke: 'fa-smog',
                haze: 'fa-smog',
                dust: 'fa-smog',
                fog: 'fa-smog',
                sand: 'fa-smog',
                ash: 'fa-smog',
                squall: 'fa-wind',
                tornado: 'fa-tornado'
              };
              const cls = map[weatherMain] || 'fa-cloud';
              el.className = 'fa-solid ' + cls + ' fa-2x text-muted';
              el.style.display = 'inline-block';
            }
          } else {
            const msg = (data && data.message) ? data.message : weatherLabels.notAvailable;
            document.getElementById('val-' + safeId).innerText = weatherLabels.notAvailable;
            document.getElementById('desc-' + safeId).innerText = msg;
            document.getElementById('humidity-' + safeId).innerText = '';
            document.getElementById('wind-' + safeId).innerText = '';
            console.warn('Weather fetch no data for coords', coord, data);
          }
        })
        .catch(err => {
          document.getElementById('val-' + safeId).innerText = weatherLabels.error;
          document.getElementById('desc-' + safeId).innerText = err && err.message ? err.message : weatherLabels.networkError;
          document.getElementById('humidity-' + safeId).innerText = '';
          document.getElementById('wind-' + safeId).innerText = '';
          console.error('Weather fetch error for coords', coord, err);
        });
    }

    fetchWeatherForCoord({ lat: city.lat, lon: city.lon });
  });
});
</script>
@endsection

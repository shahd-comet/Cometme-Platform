
<style>
    .menu-sub .menu-sub {
        margin-inline-start: 20px; /* Adjust the value as needed */
    }
</style>
<ul class="menu-inner py-1" id="menu">

<li class="menu-item" id="home" data-route="home">
        <a href="{{url('home')}}" class="dashboard menu-link" >
            <i class="menu-icon tf-icons bx bx-tachometer"></i>
            <div>{{ __('menu.dashboards') }}</div>
        </a>
    </li>

    @if(Auth::guard('user')->user()->user_type_id == 1 ||
        Auth::guard('user')->user()->user_type_id == 2)
        <li class="menu-item" id="work-plans" data-route="work-plans">
            <a href="{{url('work-plan')}}" class="menu-link">
                <i class="menu-icon tf-icons bx bx-list-check"></i>
                <div>{{ __("menu.action_items") }}</div>
            </a>
        </li>
    @endif
    
    @if(Auth::guard('user')->user()->user_type_id == 1 ||
        Auth::guard('user')->user()->user_type_id == 2)
        <li class="menu-item" id="data-collection" data-route="data-collection">
            <a href="{{url('data-collection')}}" class="menu-link">
                <i class="menu-icon tf-icons bx bx-data"></i>
                <div>{{ __("menu.data_collection") }}</div>
            </a>
        </li>
    @endif

    <li class="menu-item" id="action-items" data-route="action-items">
        <a href="{{url('action-item')}}" class="menu-link">
            <i class="menu-icon tf-icons bx bx-task"></i>
            <div>{{ __("menu.project_plans") }}</div>
        </a>
    </li>

    <li class="menu-item" id="all-active" data-route="all-active">
        <a href="{{url('all-active')}}" class="menu-link">
            <i class="menu-icon tf-icons bx bx-show"></i>
            <div>{{ __("menu.active_users_overview") }}</div>
        </a>
    </li>

    <li class="menu-item" id="communities" data-route="communities">
        <a class="menu-link menu-toggle">
            <i class="menu-icon tf-icons bx bx-home"></i>
            <div>{{ __("menu.communities") }}</div>
        </a>
        <ul class="menu-sub">
            <li class="menu-item" id="all-community" data-route="community">
                <a href="{{url('community')}}" class="menu-link" >
                    <i class=""></i>
                    <div>{{ __("menu.all") }}</div>
                </a>
            </li>
            <li class="menu-item" id="served-community" data-route="served-community">
                <a href="{{url('served-community')}}" class="menu-link" >
                    <i class=""></i>
                    <div>{{ __("menu.served") }}</div>
                </a>
            </li>
            <li class="menu-item" id="in_progress_communities" data-route="in_progress_communities">
                <a class="menu-link menu-toggle">
                    <div>{{ __("menu.in_progress") }}</div>
                </a>
                <ul class="menu-sub">
                    <li class="menu-item" id="initial-community" data-route="initial-community">
                        <a href="{{url('initial-community')}}" class="menu-link" >
                            <i class=""></i>
                            <div>{{ __("menu.initial_survey") }}</div>
                        </a>
                    </li>
                    <li class="menu-item" id="ac-community" data-route="ac-community">
                        <a href="{{url('ac-community')}}" class="menu-link" >
                            <i class=""></i>
                            <div>{{ __("menu.ac_in_progress") }}</div>
                        </a>
                    </li>
                </ul>
            </li>
            <li class="menu-item" id="representative" data-route="representative">
                <a href="{{url('representative')}}" class="menu-link" >
                    <i class=""></i>
                    <div>{{ __("menu.community_representatives") }}</div>
                </a>
            </li>
            <li class="menu-item" id="sub-community-household" data-route="sub-community-household">
                <a href="{{url('sub-community-household')}}" class="menu-link" >
                    <i class=""></i>
                    <div>{{ __("menu.sub_communities") }}</div>
                </a>
            </li>
            <li class="menu-item" id="community-compound" data-route="compound">
                <a href="{{url('compound')}}" class="menu-link" >
                    <i class=""></i>
                    <div>{{ __("menu.community_compounds") }}</div>
                </a>
            </li>
        </ul>
    </li>
    <li class="menu-item" id="households" data-route="households">
        <a class="menu-link menu-toggle">
            <i class="menu-icon tf-icons bx bx-user"></i>
            <div>{{ __("menu.households") }}</div>
        </a>
        <ul class="menu-sub">
            <li class="menu-item" id="household" data-route="household">
                <a href="{{url('household')}}" class="menu-link" >
                    <i class=""></i>
                    <div>{{ __("menu.all") }}</div>
                </a>
            </li>
            <!-- @if(Auth::guard('user')->user()->user_type_id == 1 || 
                Auth::guard('user')->user()->user_type_id == 2 || 
                Auth::guard('user')->user()->user_type_id == 3 || 
                Auth::guard('user')->user()->user_type_id == 4)
                <li class="menu-item" id="requested-household">
                    <a href="{{url('requested-household')}}" class="menu-link" >
                        <i class=""></i>
                        <div>{{ __("menu.requested_system_meter") }}</div>
                    </a>
                </li>
            @endif -->
            <li class="menu-item" id="in_progress_households" data-route="in-progress-households">
                <a href="{{ url('in-progress-households') }}" class="menu-link">
                    <i class=""></i>
                    <div>{{ __("menu.in_progress") }}</div>
                </a>
                
            </li>
            <li class="menu-item" id="served-household" data-route="served-household">
                <a href="{{url('served-household')}}" class="menu-link" >
                    <i class=""></i>
                    <div>{{ __("menu.served") }}</div>
                </a>
            </li>
            <li class="menu-item" id="displaced-household" data-route="displaced-household">
                <a href="{{url('displaced-summary')}}" class="menu-link" >
                    <i class=""></i>
                    <div>{{ __("menu.displaced_households") }}</div>
                </a>
            </li>
        </ul>
    </li>
   
    <li class="menu-item" id="public-structure" data-route="public-structure">
        <a href="{{url('public-structure')}}" class="dashboard menu-link">
            <i class="menu-icon tf-icons bx bx-buildings"></i>
            <div>{{ __("menu.public_structures") }}</div>
        </a>
    </li>

    <li class="menu-item" id="other-holder" data-route="other-holder">
        <a href="{{url('other-holder')}}" class="dashboard menu-link">
            <i class="menu-icon tf-icons bx bx-group"></i>
            <div>{{ __("menu.other_holders") }}</div>
        </a>
    </li>

    <li class="menu-item" id="requested-tab" data-route="requested-tab">
        <a class="menu-link menu-toggle">
            <i class="menu-icon tf-icons bx bx-hive"></i>
            <div>{{ __("menu.requested_services") }}</div>
        </a>
        <ul class="menu-sub">
            <li class="menu-item" id="camera-request" data-route="camera-request">
                <a href="{{url('camera-request')}}" class="menu-link" >
                    <i class=""></i>
                    <div>{{ __("menu.requested_camera") }}</div>
                </a>
            </li> 
        </ul>
    </li>
 
    <li class="menu-item" id="services" data-route="services">
        <a class="menu-link menu-toggle">
            <i class="menu-icon tf-icons bx bx-tachometer"></i>
            <div>{{ __("menu.services") }}</div>
        </a>
        <ul class="menu-sub">
            <li class="menu-item" id="energy-service" data-route="">
                <a class="menu-link menu-toggle">
                    <div>{{ __("menu.energy") }}</div>
                </a>
                <ul class="menu-sub">
                    <li class="menu-item" id="all-meter" data-route="all-meter">
                        <a href="{{url('all-meter')}}" class="menu-link" >
                            <i class=""></i>
                            <div>{{ __("menu.energy_holders") }}</div>
                        </a>
                    </li>
                </ul>
            </li>

            <li class="menu-item" id="water-service" data-route="water-service">
                <a class="menu-link menu-toggle">
                    <div>{{ __("menu.water") }}</div>
                </a>
                <ul class="menu-sub">
                    <li class="menu-item" id="all-water" data-route="all-water">
                        <a href="{{url('all-water')}}" class="menu-link" >
                            <i class=""></i>
                            <div>{{ __("menu.all_holders") }}</div>
                        </a>
                    </li>
                    <li class="menu-item" id="shared-h2o" data-route="shared-h2o">
                        <a href="{{url('shared-h2o')}}" class="menu-link" >
                            <i class=""></i>
                            <div>{{ __("menu.shared_h2o_users") }}</div>
                        </a>
                    </li>
                    <li class="menu-item" id="water-public" data-route="water-public">
                        <a href="{{url('water-public')}}" class="menu-link" >
                            <i class=""></i>
                            <div>{{ __("menu.shared_h2o_public_structures") }}</div>
                        </a>
                    </li>
                    <li class="menu-item" id="shared-grid" data-route="shared-grid">
                        <a href="{{url('shared-grid')}}" class="menu-link" >
                            <i class=""></i>
                            <div>{{ __("menu.shared_grid_holders") }}</div>
                        </a>
                    </li>
                </ul>
            </li>
            
            <li class="menu-item" id="internet-service" data-route="internet-service">
                <a class="menu-link menu-toggle">
                <!--  <i class="menu-icon tf-icons bx bx-wifi"></i>-->
                    <div>{{ __("menu.internet") }}</div>
                </a>
                <ul class="menu-sub">
                    <li class="menu-item" id="internet-user" data-route="internet-user">
                        <a href="{{url('internet-user')}}" class="menu-link" >
                            <i class=""></i>
                            <div>{{ __("menu.all_contract_holders") }}</div>
                        </a>
                    </li>
                </ul>
            </li> 

            <li class="menu-item" id="agriculture-service" data-route="agriculture-service">
                <a class="menu-link menu-toggle">
                    <div>{{ __("menu.agriculture") }}</div>
                </a>
                <ul class="menu-sub">
                    <li class="menu-item" id="agriculture-user" data-route="agriculture-user">
                        <a href="{{url('agriculture-user')}}" class="menu-link">
                            <i class=""></i>
                            <div>{{ __("menu.agriculture_users") }}</div>
                        </a>
                    </li>
<li class="menu-item" id="agriculture-analysis" data-route="agriculture-analysis">
    <a href="{{ url('agriculture-analysis') }}" class="menu-link">
        <div>{{ __("menu.agriculture_analysis") }}</div>
    </a>
</li>
                    
                </ul>
            </li>

           <li class="menu-item" data-route="camera-service">
                <a class="menu-link menu-toggle">
                    <!--  <i class="menu-icon tf-icons bx bx-wifi"></i>-->
                    <div>{{ __("menu.cameras") }}</div>
                </a>
                <ul class="menu-sub">
                    <li class="menu-item" data-route="all-cameras">
                        <a href="{{ url('all-cameras') }}" class="menu-link">
                            <i class=""></i>
                            <div>{{ __("menu.all_cameras") }}</div>
                        </a>
                    </li>
                </ul>
                @if(
                        Auth::guard('user')->user()->user_type_id == 1 ||
                        Auth::guard('user')->user()->user_type_id == 6 ||
                        Auth::guard('user')->user()->user_type_id == 10
                    )
                    <ul class="menu-sub">
                        <li class="menu-item" data-route="camera-component">
                            <a href="{{url('camera-component')}}" class="menu-link">
                                <i class=""></i>
                                <div>{{ __("menu.camera_components") }}</div>
                            </a>
                        </li>
                    </ul>
                @endif
            </li>
        </ul>
    </li>
                    
    <li class="menu-item" id="vending" data-route="vending">
        <a class="menu-link menu-toggle">
            <i class="menu-icon tf-icons bx bx-money"></i>
            <div>{{ __("menu.vending") }}</div>
        </a>
        <ul class="menu-sub">
            <li class="menu-item" id="vendor" data-route="vendor">
                <a href="{{url('vending-summary')}}" class="menu-link" >
                    <i class=""></i>
                    <div>{{ __("menu.vending") }}</div>
                </a>
            </li>
        </ul>
    </li>
    
    <li class="menu-item" id="meter-history" data-route="meter-history">
        <a class="menu-link menu-toggle">
            <i class="menu-icon tf-icons bx bx-history"></i>
            <div>{{ __("menu.meter_history") }}</div>
        </a>
        <ul class="menu-sub">
            
            <li class="menu-item" id="all-meter-histories" data-route="all-meter-histories">
                <a href="{{route('meter-history.all')}}" class="menu-link">
                    <i class=""></i>
                    <div>{{ __("menu.all_meter_histories") }}</div>
                </a>
            </li>
            <li class="menu-item" id="meter-history-component" data-route="meter-history-component">
                <a href="{{url('meter-history-component')}}" class="menu-link">
                    <i class=""></i>
                    <div>{{ __("menu.add_meter_history_component") }}</div>
                </a>
            </li>

        </ul>
    </li>

    <li class="menu-item" id="maintenance" data-route="maintenance">
        <a class="menu-link menu-toggle">
            <i class="menu-icon tf-icons bx bx-extension"></i>
            <div>{{ __("menu.maintenance_and_monitoring") }}</div>
        </a>
        <ul class="menu-sub">
            <li class="menu-item" id="all-maintenance" data-route="all-maintenance">
                <a href="{{url('all-maintenance')}}" class="menu-link" >
                    <i class=""></i>
                    <div>{{ __("menu.all_maintenance") }}</div>
                </a>
            </li>
            <li class="menu-item" id="energy-maintenance-tab" data-route="energy-maintenance-tab">
                <a class="menu-link menu-toggle">
                    <div>{{ __("menu.electricity_maintenance") }}</div>
                </a>
                <ul class="menu-sub">
                    <li class="menu-item" id="energy-maintenance" data-route="energy-maintenance">
                        <a href="{{url('energy-maintenance')}}" class="menu-link" >
                            <i class=""></i>
                            <div>{{ __("menu.all_maintenance") }}</div>
                        </a>
                    </li>
                    <li class="menu-item" id="energy-issue" data-route="energy-issue">
                        <a href="{{url('energy-issue')}}" class="menu-link" >
                            <i class=""></i>
                            <div>{{ __("menu.issues") }}</div>
                        </a>
                    </li>  
                    <li class="menu-item" id="energy-action" data-route="energy-action">
                        <a href="{{url('energy-action')}}" class="menu-link" >
                            <i class=""></i>
                            <div>{{ __("menu.actions") }}</div>
                        </a>
                    </li>
                    @if(Auth::guard('user')->user()->user_type_id == 1 ||
                        Auth::guard('user')->user()->user_type_id == 2 ||
                        Auth::guard('user')->user()->user_type_id == 4)
                        <li class="menu-item" id="energy-generator-turbine" data-route="energy-generator-turbine">
                            <a href="{{url('energy-generator-turbine')}}" class="menu-link" >
                                <i class=""></i>
                                <div>{{ __("menu.generators_turbines") }}</div>
                            </a>
                        </li>
                    @endif
                </ul>
            </li>
            <li class="menu-item" id="refrigerator-maintenance-tab" data-route="refrigerator-maintenance-tab">
                <a class="menu-link menu-toggle">
                    <div>{{ __("menu.refrigerator_maintenance") }}</div>
                </a>
                <ul class="menu-sub">
                    <li class="menu-item" id="refrigerator-maintenance" data-route="refrigerator-maintenance">
                        <a href="{{url('refrigerator-maintenance')}}" class="menu-link" >
                            <i class=""></i>
                            <div>{{ __("menu.all_maintenance") }}</div>
                        </a>
                    </li>
                    <li class="menu-item" id="refrigerator-issue" data-route="refrigerator-issue">
                        <a href="{{url('refrigerator-issue')}}" class="menu-link" >
                            <i class=""></i>
                            <div>{{ __("menu.issues") }}</div>
                        </a>
                    </li> 
                    <li class="menu-item" id="refrigerator-action" data-route="refrigerator-action">
                        <a href="{{url('refrigerator-action')}}" class="menu-link" >
                            <i class=""></i>
                            <div>{{ __("menu.actions") }}</div>
                        </a>
                    </li>
                </ul>
            </li>
            
            <li class="menu-item" id="water-maintenance-tab" data-route="water-maintenance-tab">
                <a class="menu-link menu-toggle">
                    <div>{{ __("menu.water_maintenance") }}</div>
                </a>
                <ul class="menu-sub">
                    <li class="menu-item" id="water-maintenance" data-route="water-maintenance">
                        <a href="{{url('water-maintenance')}}" class="menu-link" >
                            <i class=""></i>
                            <div>{{ __("menu.all_maintenance") }}</div>
                        </a>
                    </li>
                    <li class="menu-item" id="water-issue" data-route="water-issue">
                        <a href="{{url('water-issue')}}" class="menu-link" >
                            <i class=""></i>
                            <div>{{ __("menu.issues") }}</div>
                        </a>
                    </li>
                    <li class="menu-item" id="water-action" data-route="water-action">
                        <a href="{{url('water-action')}}" class="menu-link" >
                            <i class=""></i>
                            <div>{{ __("menu.actions") }}</div>
                        </a>
                    </li>
                </ul>
            </li>

            <li class="menu-item" id="internet-maintenance-tab" data-route="internet-maintenance-tab">
                <a class="menu-link menu-toggle">
                    <div>{{ __("menu.internet_maintenance") }}</div>
                </a>
                <ul class="menu-sub">
                    <li class="menu-item" id="internet-maintenance" data-route="internet-maintenance">
                        <a href="{{url('internet-maintenance')}}" class="menu-link" >
                            <i class=""></i>
                            <div>{{ __("menu.all_maintenance") }}</div>
                        </a>
                    </li>
                    <li class="menu-item" id="internet-issue" data-route="internet-issue">
                        <a href="{{url('internet-issue')}}" class="menu-link" >
                            <i class=""></i>
                            <div>{{ __("menu.issues") }}</div>
                        </a>
                    </li> 
                    <li class="menu-item" id="internet-action" data-route="internet-action">
                        <a href="{{url('internet-action')}}" class="menu-link" >
                            <i class=""></i>
                            <div>{{ __("menu.actions") }}</div>
                        </a>
                    </li>
                </ul>
            </li>
            <li class="menu-item" id="agriculture-maintenance-tab" data-route="agriculture-maintenance-tab">
                <a class="menu-link menu-toggle">
                    <div>{{ __("menu.agriculture_maintenance") }}</div>
                </a>
                <ul class="menu-sub">
                    <li class="menu-item" id="agriculture-maintenance" data-route="agriculture-maintenance">
                        <a href="{{url('agriculture-maintenance')}}" class="menu-link" >
                            <i class=""></i>
                            <div>{{ __("menu.all_actions_issues") }}</div>
                        </a>
                    </li>
                </ul>
            </li>

            <li class="menu-item" id="energy-safety" data-route="energy-safety">
                <a href="{{url('energy-safety')}}" class="menu-link" >
                    <i class=""></i>
                    <div>{{ __("menu.meter_safety_checks") }}</div>
                </a>
            </li>
            <li class="menu-item" id="results" data-route="results">
                <a class="menu-link menu-toggle">
                    <!-- <i class="menu-icon tf-icons bx bx-receipt"></i> -->
                    <div>{{ __("menu.water_quality_results") }}</div>
                </a>
                <ul class="menu-sub">
                    <li class="menu-item" id="water-summary" data-route="water-summary">
                        <a href="{{url('water-summary')}}" class="menu-link" >
                            <i class=""></i>
                            <div>{{ __("menu.summary") }}</div>
                        </a>
                    </li>
                    <li class="menu-item" id="quality-result" data-route="quality-result">
                        <a href="{{url('quality-result')}}" class="menu-link" >
                            <i class=""></i>
                            <div>{{ __("menu.all_results") }}</div>
                        </a>
                    </li>
                </ul>
            </li>
        </ul>
    </li>
    <li class="menu-item" id="systems" data-route="systems">
        <a class="menu-link menu-toggle">
            <i class="menu-icon tf-icons bx bx-data"></i>
            <div>{{ __("menu.systems") }}</div>
        </a>
        <ul class="menu-sub">
            <li class="menu-item" id="system-component" data-route="system-component">
                <a href="{{url('system-component')}}" class="menu-link" >
                    <i class=""></i>
                    <div>{{ __("menu.system_components") }}</div>
                </a>
            </li>
            <li class="menu-item" id="energy" data-route="energy">
                <a class="menu-link menu-toggle">
                    <div>{{ __("menu.energy") }}</div>
                </a>
                <ul class="menu-sub">
                    <li class="menu-item" id="energy-system-summary" data-route="energy-system-summary">
                        <a href="{{url('energy-system-summary')}}" class="menu-link" >
                            <i class=""></i>
                            <div>{{ __("menu.energy_system") }}</div>
                        </a>
                    </li>
                @if(Auth::guard('user')->user()->user_type_id == 1 ||
                Auth::guard('user')->user()->user_type_id == 2)
                    <li class="menu-item" id="energy-cost" data-route="energy-cost">
                        <a href="{{url('energy-cost')}}" class="menu-link" >
                            <i class=""></i>
                            <div>{{ __("menu.energy_cost") }}</div>
                        </a>
                    </li>
                @endif
                @if(Auth::guard('user')->user()->user_type_id == 1)
                    <li class="menu-item" id="donor-cost" data-route="donor-cost">
                        <a href="{{url('donor-cost')}}" class="menu-link" >
                            <i class=""></i>
                            <div>{{ __("menu.donor_fund") }}</div>
                        </a>
                    </li>
                @endif
                </ul>
            </li>
            <li class="menu-item" id="water-system-tab" data-route="water-system-tab">
                <a class="menu-link menu-toggle">
                    <i class=""></i>
                    <div>{{ __("menu.water_system") }}</div>
                </a>
                <ul class="menu-sub">
                    <li class="menu-item" id="water-system" data-route="water-system">
                        <a href="{{url('water-system')}}" class="menu-link" >
                            <i class=""></i>
                            <div>{{ __("menu.all_water_systems") }}</div>
                        </a> 
                    </li>
                    <li class="menu-item" id="water-log" data-route="water-log">
                        <a href="{{url('water-log')}}" class="menu-link" >
                            <i class=""></i>
                            <div>{{ __("menu.water_logframe") }}</div>
                        </a>
                    </li>
                </ul>
            </li>

            <li class="menu-item" id="internet-system-tab" data-route="internet-system-tab">
                <a class="menu-link menu-toggle">
                    <div>{{ __("menu.internet_system") }}</div>
                </a>
                <ul class="menu-sub">
                    <li class="menu-item" id="internet-system" data-route="internet-system">
                        <a href="{{url('internet-system')}}" class="menu-link" >
                            <i class=""></i>
                            <div>{{ __("menu.all_internet_systems") }}</div>
                        </a>
                    </li>
                    <!-- <li class="menu-item" id="internet-cluster">
                        <a href="{{url('internet-cluster')}}" class="menu-link" >
                            <i class=""></i>
                            <div>{{ __("menu.all_internet_clusters") }}</div>
                        </a>
                    </li> -->
                </ul>
            </li> 

            <li class="menu-item" id="agriculture-system-tab" data-route="agriculture-system-tab">   
                <a class="menu-link menu-toggle">
                    <div>{{ __("menu.agriculture_system") }}</div>
                </a>
                <ul class="menu-sub">
                    <li class="menu-item" id="agriculture-system" data-route="agriculture-system">
                        <a href="{{url('agriculture-system')}}" class="menu-link">
                            <i class=""></i>
                            <div>{{ __("menu.all_agriculture_systems") }}</div>
                        </a>
                    </li>
                </ul>
            </li>
        </ul>
    </li>

    
    <li class="menu-item" id="incidents" data-route="">
        <a class="menu-link menu-toggle">
            <i class="menu-icon tf-icons bx bx-error-alt"></i>
            <div>{{ __("menu.incidents") }}</div>
        </a>
        <ul class="menu-sub">
            <li class="menu-item" id="all-incident" data-route="all-incident">
                <a href="{{url('all-incident')}}" class="menu-link" >
                    <i class=""></i>
                    <div>{{ __("menu.all_incidents") }}</div>
                </a>
            </li>
        </ul>
    </li>

    <li class="menu-item" id="regions" data-route="regions">
        <a class="menu-link menu-toggle">
            <i class="menu-icon tf-icons bx bx-map"></i>
            <div>{{ __("menu.regions") }}</div>
        </a>
        <ul class="menu-sub">
            <li class="menu-item" id="region" data-route="region">
                <a href="{{url('region')}}" class="menu-link" >
                    <i class=""></i>
                    <div>{{ __("menu.all_regions") }}</div>
                </a>
            </li>
            <li class="menu-item" id="sub-region" data-route="sub-region">
                <a href="{{url('sub-region')}}" class="menu-link" >
                    <i class=""></i>
                    <div>{{ __("menu.sub_regions") }}</div>
                </a>
            </li>
            <li class="menu-item" id="sub-sub-region" data-route="sub-sub-region">
                <a href="{{url('sub-sub-region')}}" class="menu-link" >
                    <i class=""></i>
                    <div>{{ __("menu.sub_sub_regions") }}</div>
                </a>
            </li>
            <li class="menu-item" data-route="towns">
                <a href="{{url('towns')}}" class="menu-link">
                    <i class=""></i>
                    <div>{{ __("menu.all_towns") }}</div>
                </a>
            </li>
        </ul>
    </li>
    
    <li class="menu-item" id="workshop" data-route="workshop">
        <a href="{{url('all-workshop')}}" class="menu-link">
            <i class="menu-icon tf-icons bx bx-book-alt"></i>
            <div>{{ __("menu.workshops") }}</div>
        </a>
    </li>

    @if(Auth::guard('user')->user()->user_type_id == 1 ||
        Auth::guard('user')->user()->user_type_id == 2)
    <li class="menu-item" id="donor" data-route="donor">
        <a href="{{url('donor')}}" class="menu-link" >
            <i class="menu-icon tf-icons bx bx-money"></i>
            <div>{{ __("menu.donors") }}</div>
        </a>
    </li>
    <!-- <li class="menu-item" id="chart">
        <a href="{{url('chart')}}" class="menu-link">
            <i class="menu-icon tf-icons bx bx-chart"></i>
            <div>{{ __("menu.charts") }}</div>
        </a>
    </li> -->
    <li class="menu-item" id="user" data-route="user">
        <a href="{{url('user')}}" class="menu-link">
            <i class="menu-icon tf-icons bx bx-group"></i>
            <div>{{ __("menu.users") }}</div>
        </a>
    </li>
    @if(Auth::guard('user')->check() && in_array((int) Auth::guard('user')->user()->user_type_id, [1, 2], true))
    <li class="menu-item {{ request()->routeIs('employee-activities.*') ? 'active' : '' }}" id="employee-activities" data-route="employee-activities">
        <a href="{{ route('employee-activities.index') }}" class="menu-link">
            <i class="menu-icon tf-icons bx bx-history"></i>
            <div>Employee Activities</div>
        </a>
    </li>
@endif
    <li class="menu-item" id="setting" data-route="setting">
        <a href="{{url('setting')}}" class="menu-link">
            <i class="menu-icon tf-icons bx bx-cog"></i>
            <div>{{ __("menu.settings") }}</div>
        </a>
    </li>
    @endif
</ul>


<script>
(function waitForjQuery(){
    function init($){
        const currentUrl = new URL(window.location.href);
        const pathSegments = currentUrl.pathname.split('/').filter(Boolean);
        const lastPart = pathSegments[pathSegments.length - 1] || '';

        const routes = {
        "home":                     { active: ["home"] },
        "all-active":               { active: ["all-active"] },
        "work-plan":                { active: ["work-plans"] },
        "action-item":              { active: ["action-items"] },
        "data-collection":          { active: ["data-collection"] },

        // Regions
        "region":                   { active: ["region"],           open: ["regions"] },
        "sub-region":               { active: ["sub-region"],       open: ["regions"] },
        "sub-sub-region":           { active: ["sub-sub-region"],   open: ["regions"] },
        "towns":                    { active: ["towns"],            open: ["regions"] },

        // Communities
        "in-progress-communities":  { active: ["all-community"],    open: ["communities"] },
        "all-community":            { active: ["all-community"],    open: ["communities"] },
        "initial-community":        { active: ["initial-community", "all-community"], open: ["communities"] },
        "ac-community":             { active: ["ac-community",      "all-community"], open: ["communities"] },
        "representative":           { active: ["representative"],   open: ["communities"] },
        "sub-community-household":  { active: ["sub-community-household"], open: ["communities"] },
        "community-compound":       { active: ["community-compound"], open: ["communities"] },
        "served-community":         { active: ["served-community"], open: ["communities"] },

        // Public Structures
        "public-structure":         { active: ["public-structure"] },

        // Other holder
        "other-holder":         { active: ["other-holder"] },

        // Requested Services
        "energy-request":           { active: ["energy-request"],   open: ["requested-tab"] },
        "water-request":            { active: ["water-request"],    open: ["requested-tab"] },
        "camera-request":           { active: ["camera-request"],   open: ["requested-tab"] },

        // Energy Services
        "all-meter":                { active: ["all-meter"],        open: ["energy-service", "services"] },
        "household-meter":          { active: ["household-meter"],  open: ["energy-service", "services"] },
        "energy-public":            { active: ["energy-public"],    open: ["energy-service", "services"] },
        "comet-meter":              { active: ["comet-meter"],      open: ["energy-service", "services"] },
        "refrigerator-user":        { active: ["refrigerator-user"], open: ["energy-service", "services"] },
        "vending-history":                   { active: ["vendor"],           open: ["vending"] },
        "vending-point":            { active: ["vendor"],           open: ["vending"] },

        // Water Services
        "all-water":                { active: ["all-water"],        open: ["water-service", "services"] },
        "shared-h2o":               { active: ["shared-h2o"],       open: ["water-service", "services"] },
        "water-public":             { active: ["water-public"],     open: ["water-service", "services"] },
        "shared-grid":              { active: ["shared-grid"],      open: ["water-service", "services"] },

        // Internet Services
        "internet-user":            { active: ["internet-user"],    open: ["internet-service", "services"] },

        // Agriculture Services
        "agriculture-user":         { active: ["agriculture-user"], open: ["agriculture-service", "services"] },
        "agriculture-sampling": {
            active: ["agriculture-analysis"],
            open: ["agriculture-service", "services"]
        },

        // Camera Services
        "all-cameras":              { active: ["all-cameras"],      open: ["camera-service", "services"] },
        "camera-component":         { active: ["camera-component"], open: ["camera-service", "services"] },

        // Households
        "household":                { active: ["household"],        open: ["households"] },
        "in-progress-households":   { active: ["in-progress-households"], open: ["households"] },
        "served-household":         { active: ["served-household"], open: ["households"] },
        "displaced-household":      { active: ["displaced-household"], open: ["households"] },

        // Meter History
        "all-meter-histories":          { active: ["all-meter-histories"],      open: ["meter-history"] },
        "meter-history-component":      { active: ["meter-history-component"],  open: ["meter-history"] },
        // handles /meter-history/component shape
        "component":                    { active: ["meter-history-component"],  open: ["meter-history"] },

        // Maintenance
        "all-maintenance":          { active: ["all-maintenance"],  open: ["maintenance"] },
        "energy-maintenance":       { active: ["energy-maintenance"], open: ["energy-maintenance-tab", "maintenance"] },
        "energy-issue":             { active: ["energy-issue"],     open: ["energy-maintenance-tab", "maintenance"] },
        "energy-action":            { active: ["energy-action"],    open: ["energy-maintenance-tab", "maintenance"] },
        "energy-generator-turbine": { active: ["energy-generator-turbine"], open: ["energy-maintenance-tab", "maintenance"] },
        "refrigerator-maintenance": { active: ["refrigerator-maintenance"], open: ["refrigerator-maintenance-tab", "maintenance"] },
        "refrigerator-issue":       { active: ["refrigerator-issue"], open: ["refrigerator-maintenance-tab", "maintenance"] },
        "refrigerator-action":      { active: ["refrigerator-action"], open: ["refrigerator-maintenance-tab", "maintenance"] },
        "water-maintenance":        { active: ["water-maintenance"], open: ["water-maintenance-tab", "maintenance"] },
        "water-issue":              { active: ["water-issue"],      open: ["water-maintenance-tab", "maintenance"] },
        "water-action":             { active: ["water-action"],     open: ["water-maintenance-tab", "maintenance"] },
        "internet-maintenance":     { active: ["internet-maintenance"], open: ["internet-maintenance-tab", "maintenance"] },
        "internet-issue":           { active: ["internet-issue"],   open: ["internet-maintenance-tab", "maintenance"] },
        "internet-action":          { active: ["internet-action"],  open: ["internet-maintenance-tab", "maintenance"] },
        "energy-safety":            { active: ["energy-safety"],    open: ["maintenance"] },
        "water-summary":            { active: ["water-summary"],    open: ["results", "maintenance"] },
        "quality-result":           { active: ["quality-result"],   open: ["results", "maintenance"] },

        // Systems
        "energy-system-summary":            { active: ["energy-system-summary"],    open: ["energy", "systems"] },
        "energy-cost":              { active: ["energy-cost"],      open: ["energy", "systems"] },
        "donor-cost":               { active: ["donor-cost"],       open: ["energy", "systems"] },
        "water-system":             { active: ["water-system"],     open: ["water-system-tab", "systems"] },
        "water-log":                { active: ["water-log"],        open: ["water-system-tab", "systems"] },
        "internet-system":          { active: ["internet-system"],  open: ["internet-system-tab", "systems"] },
        "agriculture-system":       { active: ["agriculture-system"], open: ["agriculture-system-tab", "systems"] },

        // Incidents
        "all-incident":             { active: ["all-incident"],     open: ["incidents"] },

        // Misc
        "all-workshop":             { active: ["workshop"] },
        "workshop":                 { active: ["workshop"] },
        "donor":                    { active: ["donor"] },
        "user":                     { active: ["user"] },
        "setting":                  { active: ["setting"] },
    };

    function markActive(dataRoute) {
        const $item = $(`[data-route="${dataRoute}"]`);
        if (!$item.length) return;
        $item.addClass("active");
        $item.children("a.menu-link").addClass("active");
        $item.parents("li.menu-item").each(function () {
            $(this).addClass("open");
            $(this).children("a.menu-link").addClass("active");
        });
        // ensure submenu is visible for active items
        $item.children("ul.menu-sub").show();
    }

    function markOpen(dataRoute) {
        const $item = $(`[data-route="${dataRoute}"]`);
        if (!$item.length) return;
        $item.addClass("open");
        $item.children("a.menu-link").addClass("active").attr('aria-expanded', 'true');
        $item.parents("li.menu-item").each(function () {
            $(this).addClass("open");
            $(this).children("a.menu-link").addClass("active").attr('aria-expanded', 'true');
        });
        $item.children("ul.menu-sub").show();
    }

    // Special case: /meter-history/all
    if (lastPart === "all" && pathSegments.includes("meter-history")) {
        markActive("all-meter-histories");
        markOpen("meter-history");
        return;
    }

    let route = routes[lastPart];

    if (!route) {
        // try any path segment (right-to-left)
        const candidates = [...pathSegments].reverse();
        for (const segment of candidates) {
            if (routes[segment]) {
                route = routes[segment];
                break;
            }
        }
    }

    if (!route) {
        // fallback: find any route key that appears in the pathname (prefer longer keys)
        const pathname = currentUrl.pathname;
        let bestKey = null;
        Object.keys(routes).forEach(key => {
            if (pathname.indexOf('/' + key) !== -1) {
                if (!bestKey || key.length > bestKey.length) bestKey = key;
            }
        });
        if (bestKey) route = routes[bestKey];
    }

    if (!route) {
        const pathname = currentUrl.pathname;
        let bestEl = null;
        $('[data-route]').each(function () {
            const dr = $(this).data('route');
            if (!dr) return;
            const exact = pathSegments.includes(String(dr));
            const contains = pathname.indexOf('/' + dr) !== -1;
            if (exact || contains) {
                if (!bestEl) bestEl = { el: $(this), key: dr };
                else if (String(dr).length > String(bestEl.key).length) bestEl = { el: $(this), key: dr };
            }
        });
        if (bestEl) {
            // build a synthetic route object using the data-route as active
            route = { active: [bestEl.key] };
        } else {
            return; // still nothing matched
        }
    }

    (route.active || []).forEach(markActive);
    (route.open   || []).forEach(markOpen);

    // make sure open parents' submenus are visible on load
    $('li.menu-item.open').each(function (){
        $(this).children('ul.menu-sub').show();
        $(this).children('a.menu-link').attr('aria-expanded','true');
    });

        // Toggle behavior for menu-toggle links
        $(document).on('click', 'a.menu-link.menu-toggle', function (e) {
        e.preventDefault();
        const $link = $(this);
        const $li = $link.closest('li.menu-item');
        const $sub = $li.children('ul.menu-sub');

        if (!$sub.length) return;

        if ($li.hasClass('open')) {
            $li.removeClass('open');
            $link.removeClass('active').attr('aria-expanded','false');
            $sub.slideUp(180);
        } else {
            // close sibling menus at same level for tidy behavior
            $li.siblings('li.menu-item.open').each(function(){
                $(this).removeClass('open').children('a.menu-link').removeClass('active').attr('aria-expanded','false');
                $(this).children('ul.menu-sub').slideUp(180);
            });
            $li.addClass('open');
            $link.addClass('active').attr('aria-expanded','true');
            $sub.slideDown(200);
        }
        });
    }

    if (window.jQuery) init(window.jQuery);
    else {
        const jqInterval = setInterval(function(){
            if (window.jQuery) {
                clearInterval(jqInterval);
                init(window.jQuery);
            }
        }, 50);
        setTimeout(function(){ clearInterval(jqInterval); }, 5000);
    }
})();
</script>
<?php

/*
|--------------------------------------------------------------------------
| Employee Activities: display settings
|--------------------------------------------------------------------------
|
| Readable names for the Employee Activities page. Nothing here changes
| what is stored; it only decides how stored activities are shown.
|
| Note: 'storage_timezone' is read by the controller (default: app.timezone).
| Only set it if activity times are stored in a different timezone.
|
*/

return [

    // How many activities "Load more" adds each time.
    'per_page' => 25,

    // Write activities with a queued job after the save commits.
    // Only turn on when a queue worker runs (php artisan queue:work) and QUEUE_CONNECTION is not "sync".
    'queue' => (bool) env('EMPLOYEE_ACTIVITY_QUEUE', false),

    // The three "today" cards are recalculated at most this often (seconds).
    'cards_cache_seconds' => 60,

    // The daily employee-activities:archive command moves activities older than this
    // to the archive table (nothing is deleted). 0 turns archiving off.
    'archive_after_months' => (int) env('EMPLOYEE_ACTIVITY_ARCHIVE_MONTHS', 6),
    'archive_table' => 'employee_activities_archive',

    // php artisan employee-activities:clean moves activities that are not employee work
    // (automatic recalculations, saves with no change) to this table. Nothing is deleted;
    // --restore moves them back.
    'removed_table' => 'employee_activities_removed',

    /*
    |--------------------------------------------------------------------------
    | Monthly team reports
    |--------------------------------------------------------------------------
    |
    | On the 1st of each month, php artisan employee-activities:monthly-report
    | writes last month's reports (one Excel file per team, and a summary for
    | management) and uploads them to Dropbox. Once every file is confirmed in
    | Dropbox, the activities before last month are moved to the archive, so
    | last month stays on the page. If anything fails, nothing is archived and
    | the people in 'notify' get an email.
    |
    */
    'monthly_report' => [
        // Team => job titles, written as in the user_types table (capital letters do not matter).
        // Names, not ids: the ids are not the same in every copy of the database.
        // Anyone whose job title is not listed is in 'other_team'.
        'teams' => [
            'Energy' => ['Energy Installations Manager', 'Electricity Technician'],
            'Internet & Cameras' => ['Internet Project Manager', 'Internet Technician'],
            'Water' => ['Water Project Manager', 'Water Installations Manager', 'Water Installation Technician'],
            'Agriculture' => ['Agriculture Manager', 'Agriculture Technician'],
            'IT' => ['Database Manager', 'Software Engineer'],
        ],

        // People whose job title on the platform is not their team (admins have the title
        // "Super Admin" or "Admin" for their permissions): team => names as in users.name, or user ids.
        // This comes before the job title.
        'people' => [
            'Energy' => ['Dahham Abu Aram'],
            'IT' => ['Shahd Fakhouri', 'Leqa Daghameen'],
        ],

        'other_team' => 'Other employees',

        // Dropbox folder; each month gets its own folder inside it ("…/2026-12").
        'dropbox_folder' => env('EMPLOYEE_ACTIVITY_REPORT_FOLDER', '/Employee Activity Reports'),

        // Who is emailed when a report fails, comma separated.
        'notify' => array_values(array_filter(array_map('trim', explode(',', (string) env('EMPLOYEE_ACTIVITY_REPORT_NOTIFY', ''))))),
    ],

    // Dropbox app used to upload the monthly reports (see docs in App\Support\Dropbox).
    'dropbox' => [
        'app_key' => env('DROPBOX_APP_KEY'),
        'app_secret' => env('DROPBOX_APP_SECRET'),
        'refresh_token' => env('DROPBOX_REFRESH_TOKEN'),
    ],

    // Section names shown in filters and badges.
    'sections' => [
        'communities' => 'Communities',
        'households' => 'Households',
        'displaced' => 'Displaced',
        'energy' => 'Energy',
        'water' => 'Water',
        'internet' => 'Internet',
        'agriculture' => 'Agriculture',
        'cameras' => 'Cameras',
        'refrigerators' => 'Refrigerators',
        'incidents' => 'Incidents',
        'maintenance' => 'Maintenance',
        'workshops' => 'Workshops',
        'donors' => 'Donors',
        'work_plan' => 'Work plan',
        'regions' => 'Regions & towns',
        'users' => 'Users',
        'settings' => 'Settings & lists',
        'authentication' => 'Sign in / out',
    ],

    /*
    |--------------------------------------------------------------------------
    | Tracking every record
    |--------------------------------------------------------------------------
    |
    | Every App\Models record that is added, changed, archived or deleted is
    | logged (see App\Providers\EmployeeActivityServiceProvider), except the
    | models listed in 'untracked' and the ones that have their own
    | Tracks*Activity trait (households, agriculture holders, energy, water).
    |
    */

    'track_all_models' => env('EMPLOYEE_ACTIVITY_TRACK_ALL', true),

    // Internal or automatic tables that are not employee work.
    'untracked' => [
        App\Models\EmployeeActivity::class,
        App\Models\UserCode::class,              // two-factor codes
        App\Models\InternetMetric::class,        // daily automatic metrics
        App\Models\InternetMetricCluster::class, // daily automatic metrics
        App\Models\AgricultureImportContext::class,
    ],

    // Which section a record belongs to, matched on the model name (first match wins).
    'section_rules' => [
        '/^Displaced/' => 'displaced',
        '/^Action(Item|ItemOther|Category|Priority|Status)$/' => 'work_plan',
        '/Incident|^MgAffectedHousehold$/' => 'incidents',
        '/Maintenance|^(Energy|Water|Internet|Refrigerator|Agriculture|H2o)(Action|Issue)/' => 'maintenance',
        '/^Refrigerator/' => 'refrigerators',
        '/Camera|^Nvr/' => 'cameras',
        '/^Workshop/' => 'workshops',
        '/^(Donor|CommunityDonor)$/' => 'donors',
        '/Internet|^(Router|Switche|PatchPanel|PatchCord|AirPatchPanel|Keystone|LineOfSight)$|^NetworkCabinet/' => 'internet',
        '/Agriculture|^(GreenHouse|AzollaType|FeedItem|AnimalType)$|^Herd/' => 'agriculture',
        '/Water|^H2o|^Grid|^Cistern$|^Bsf/' => 'water',
        '/Energy|Meter|^Electric|^Vend|^FireExtinguisher|^Fbs|^Mg|^Returned|^Deactivated|^(PowerDistributor|SalePoint|Replacement|InstallationType|MountingAccessory)$/' => 'energy',
        '/^(Region|SubRegion|SubSubRegion|Town|Settlement|NearbyTown|NearbySettlement)$/' => 'regions',
        '/^(User|Role|Permission|UserType|UserRoleType|Admin)$/' => 'users',
        '/Household|^(YoungHolder|HomePhoto|TownHolder)$/' => 'households',
        '/^(Community|SubCommunity|Compound|PublicStructure|School|Structure|SecondNameCommunity)/' => 'communities',
    ],

    // Columns that hold a record's own name, in order of preference.
    'name_fields' => [
        'english_name', 'name', 'household_name', 'system_name', 'donor_name',
        'user_name', 'arabic_name', 'title', 'model', 'meter_number', 'fake_meter_number',
        'profession_name', 'status', 'type', 'comet_id',
    ],

    // When a record has no name of its own (photos, equipment, links…),
    // it is named after the first of these records it belongs to.
    'name_parents' => [
        'household_id' => ['households', 'english_name'],
        'public_structure_id' => ['public_structures', 'english_name'],
        // People living in a town (internet users, refrigerators…), shown by name, not "Town holder #385".
        'town_holder_id' => ['town_holders', 'english_name'],
        // Agriculture records of one farmer (e.g. their own copy of a system's components):
        // named after the farmer, not the Azolla system shared by everyone.
        'agriculture_holder_id' => ['agriculture_holders', 'household_id', ['households', 'english_name']],
        'energy_system_id' => ['energy_systems', 'name'],
        'water_system_id' => ['water_systems', 'name'],
        'internet_system_id' => ['internet_systems', 'system_name'],
        'agriculture_system_id' => ['agriculture_systems', 'name'],
        'vendor_id' => ['vendors', 'english_name'],
        'donor_id' => ['donors', 'donor_name'],
        'compound_id' => ['compounds', 'english_name'],
        'town_id' => ['towns', 'english_name'],
        'community_id' => ['communities', 'english_name'],
    ],

    // Record types: the word used in sentences, and the page that opens the record.
    // 'route' is a named route that takes the record id; leave null when there is no page.
    'subjects' => [
        App\Models\Household::class => ['label' => 'household', 'route' => 'household.edit'],
        App\Models\AgricultureHolder::class => ['label' => 'agriculture holder', 'route' => 'agriculture-user.edit'],
        App\Models\AllEnergyMeter::class => ['label' => 'energy meter', 'route' => 'all-meter.edit'],
        App\Models\AllEnergyMeterDonor::class => ['label' => 'energy donor', 'route' => null, 'strip' => '/^Donor link: /u'],
        App\Models\AllEnergyMeterNewDonor::class => ['label' => 'energy donor', 'route' => null, 'strip' => '/^Donor link: /u'],
        App\Models\HouseholdMeter::class => ['label' => 'shared energy user', 'route' => null, 'strip' => '/^Sharing: /u'],
        // Water names are stored as "Water beneficiary — Name": the type is already in the sentence.
        App\Models\AllWaterHolder::class => ['label' => 'water beneficiary', 'route' => 'all-water.edit', 'strip' => '/^[^—]{1,60} — /u'],
        App\Models\AllWaterHolderDonor::class => ['label' => 'water donor', 'route' => null, 'strip' => '/^[^—]{1,60} — /u'],
        App\Models\H2oUser::class => ['label' => 'H2O user', 'route' => null, 'strip' => '/^[^—]{1,60} — /u'],
        App\Models\H2oPublicStructure::class => ['label' => 'H2O public structure', 'route' => null, 'strip' => '/^[^—]{1,60} — /u'],
        App\Models\H2oSharedUser::class => ['label' => 'shared H2O user', 'route' => null, 'strip' => '/^[^—]{1,60} — /u'],
        App\Models\H2oSharedPublicStructure::class => ['label' => 'shared H2O public structure', 'route' => null, 'strip' => '/^[^—]{1,60} — /u'],
        App\Models\GridUser::class => ['label' => 'grid user', 'route' => null, 'strip' => '/^[^—]{1,60} — /u'],
        App\Models\GridPublicStructure::class => ['label' => 'grid public structure', 'route' => null, 'strip' => '/^[^—]{1,60} — /u'],
        App\Models\GridSharedUser::class => ['label' => 'shared grid user', 'route' => null, 'strip' => '/^[^—]{1,60} — /u'],
        App\Models\WaterNetworkUser::class => ['label' => 'water network user', 'route' => null, 'strip' => '/^[^—]{1,60} — /u'],
        App\Models\WaterRequestSystem::class => ['label' => 'water request', 'route' => 'water-request.edit', 'strip' => '/^[^—]{1,60} — /u'],
        App\Models\WaterHolderDonorPivot::class => ['label' => 'water donor', 'route' => null, 'strip' => '/^[^—]{1,60} — /u'],

        // Other records with their own page. Any model not listed here still gets logged,
        // with a label made from its name (e.g. "energy incident photo") and no link.
        App\Models\DisplacedHousehold::class => ['label' => 'displaced household', 'route' => 'displaced-household.edit'],
        App\Models\Community::class => ['label' => 'community', 'route' => 'community.edit'],
        App\Models\Compound::class => ['label' => 'compound', 'route' => 'compound.edit'],
        App\Models\InternetUser::class => ['label' => 'internet user', 'route' => 'internet-user.edit'],
        App\Models\InternetSystem::class => ['label' => 'internet system', 'route' => 'internet-system.edit'],
        App\Models\EnergySystem::class => ['label' => 'energy system', 'route' => 'energy-system.edit'],
        App\Models\WaterSystem::class => ['label' => 'water system', 'route' => 'water-system.edit'],
        App\Models\AgricultureSystem::class => ['label' => 'agriculture system', 'route' => 'agriculture-system.edit'],
        App\Models\AllIncident::class => ['label' => 'incident', 'route' => 'all-incident.edit'],
        App\Models\CameraCommunity::class => ['label' => 'camera installation', 'route' => 'camera.edit'],
        App\Models\RefrigeratorHolder::class => ['label' => 'refrigerator holder', 'route' => 'refrigerator-user.edit'],
        App\Models\Vendor::class => ['label' => 'vending point', 'route' => 'vending-point.edit'],
        App\Models\WorkshopCommunity::class => ['label' => 'workshop', 'route' => 'all-workshop.edit'],
        App\Models\ActionItem::class => ['label' => 'action item', 'route' => 'action-item.edit'],
    ],

    // Readable field names. Fields not listed here are shown as "Field name" from the column.
    'fields' => [
        'english_name' => 'Name (English)',
        'arabic_name' => 'Name (Arabic)',
        'women_name_arabic' => 'Woman name (Arabic)',
        'user_name' => 'User name',
        'user_name_arabic' => 'User name (Arabic)',
        'comet_id' => 'Comet ID',
        'phone_number' => 'Phone',
        'community_id' => 'Community',
        'household_id' => 'Household',
        'public_structure_id' => 'Public structure',
        'town_holder_id' => 'Town holder',
        'profession_id' => 'Profession',
        'household_status_id' => 'Household status',
        'water_holder_status_id' => 'Water status',
        'water_request_status_id' => 'Request status',
        'water_system_status_id' => 'Water system status',
        'water_system_status' => 'Water system status',
        'water_system_type_id' => 'Water system type',
        'water_system_cycle_id' => 'Water cycle',
        'water_service' => 'Water service',
        'energy_system_id' => 'Energy system',
        'energy_system_type_id' => 'Energy system type',
        'energy_system_status_id' => 'Energy system status',
        'energy_system_status' => 'Energy system status',
        'energy_system_cycle_id' => 'Energy cycle',
        'energy_service' => 'Energy service',
        'energy_meter' => 'Energy meter',
        'energy_user_id' => 'Energy user',
        'internet_system_status' => 'Internet status',
        'electricity_source' => 'Electricity source',
        'electricity_source_shared' => 'Shared electricity source',
        'agriculture_holder_status_id' => 'Agriculture status',
        'agriculture_installation_type_id' => 'Installation type',
        'agriculture_system_cycle_id' => 'Agriculture cycle',
        'installation_type_id' => 'Installation type',
        'meter_case_id' => 'Meter status',
        'meter_case_description_id' => 'Meter status reason',
        'meter_number' => 'Meter number',
        'fake_meter_number' => 'Temporary meter number',
        'meter_active' => 'Meter active',
        'meter_notes' => 'Meter notes',
        'daily_limit' => 'Daily limit',
        'ground_connected' => 'Ground connected',
        'vendor_id' => 'Vendor',
        'vendor_username_id' => 'Vendor user',
        'donor_id1' => 'Donor 1',
        'donor_id2' => 'Donor 2',
        'donor_id3' => 'Donor 3',
        'h2o_status_id' => 'H2O status',
        'bsf_status_id' => 'BSF status',
        'number_of_h20' => 'Number of H2O',
        'number_of_bsf' => 'Number of BSF',
        'h2o_request_date' => 'H2O request date',
        'h2o_installation_date' => 'H2O installation date',
        'installation_date' => 'Installation date',
        'installation_year' => 'Installation year',
        'request_date' => 'Request date',
        'requested_date' => 'Request date',
        'completed_date' => 'Completed date',
        'confirmation_date' => 'Confirmation date',
        'confirmation_notes' => 'Confirmation notes',
        'last_surveyed_date' => 'Last survey date',
        'last_purchase_date' => 'Last purchase date',
        'date' => 'Date',
        'number_of_people' => 'People',
        'number_of_male' => 'Men',
        'number_of_female' => 'Women',
        'number_of_adults' => 'Adults',
        'number_of_children' => 'Children',
        'school_students' => 'School students',
        'university_students' => 'University students',
        'size_of_herd' => 'Herd size',
        'size_of_herds' => 'Herd size',
        'size_of_goat' => 'Goats',
        'size_of_cow' => 'Cows',
        'size_of_camel' => 'Camels',
        'size_of_chicken' => 'Chickens',
        // Door to door survey answers, shown on the household's line (App\Support\HouseholdSurveyChanges).
        'number_of_structures' => 'Structures',
        'number_of_kitchens' => 'Kitchens',
        'number_of_animal_shelters' => 'Animal shelters',
        'number_of_cave' => 'Caves',
        'number_of_cisterns' => 'Cisterns',
        'volume_of_cisterns' => 'Cisterns volume (liters)',
        'depth_of_cisterns' => 'Cisterns depth (meters)',
        'distance_from_house' => 'Distance from house (meters)',
        'shared_cisterns' => 'Shared cistern',
        'is_there_house_in_town' => 'House in town',
        'is_there_izbih' => 'Izbih',
        'how_long' => 'How long (months)',
        'length_of_stay' => 'Length of stay (months)',
        'demolition_order' => 'Demolition order',
        'referred_by' => 'Referred by',
        'referred_by_id' => 'Referred by',
        'main_holder_id' => 'Main holder',
        'is_archived' => 'Archived',
        'is_main' => 'Main holder',
        'is_complete' => 'Completed',
        'is_paid' => 'Paid',
        'is_delivery' => 'Delivered',
        'is_surveyed' => 'Surveyed',
        'is_h2o' => 'H2O',
        'is_network' => 'Water network',
        'is_small_grid' => 'Small grid',
        'is_large_grid' => 'Large grid',
        'is_main_mixer' => 'Main mixer',
        'area' => 'Area',
        'alternative_area' => 'Alternative area',
        'area_of_installation' => 'Installation area',
        'azolla_unit' => 'Azolla units',
        'notes' => 'Notes',
        'misc' => 'Other notes',
        'days' => 'Days',
    ],

    // Fields that hold an id: show the name from this table/column instead of the number.
    'lookups' => [
        'community_id' => ['communities', 'english_name'],
        'household_id' => ['households', 'english_name'],
        'public_structure_id' => ['public_structures', 'english_name'],
        'town_holder_id' => ['town_holders', 'english_name'],
        'profession_id' => ['professions', 'profession_name'],
        'household_status_id' => ['household_statuses', 'status'],
        'water_holder_status_id' => ['water_holder_statuses', 'status'],
        'water_request_status_id' => ['water_request_statuses', 'name'],
        'water_system_status_id' => ['water_system_statuses', 'status'],
        'water_system_type_id' => ['water_system_types', 'type'],
        'water_system_cycle_id' => ['water_system_cycles', 'name'],
        'energy_system_id' => ['energy_systems', 'name'],
        'energy_system_type_id' => ['energy_system_types', 'name'],
        'energy_system_status_id' => ['energy_system_statuses', 'name'],
        'energy_system_cycle_id' => ['energy_system_cycles', 'name'],
        'agriculture_holder_status_id' => ['agriculture_holder_statuses', 'english_name'],
        'agriculture_installation_type_id' => ['agriculture_installation_types', 'english_name'],
        'agriculture_system_cycle_id' => ['agriculture_system_cycles', 'name'],
        'installation_type_id' => ['installation_types', 'type'],
        'meter_case_id' => ['meter_cases', 'meter_case_name_english'],
        'meter_case_description_id' => ['meter_case_descriptions', 'english_name'],
        'vendor_id' => ['vendors', 'english_name'],
        'h2o_status_id' => ['h2o_statuses', 'status'],
        'bsf_status_id' => ['bsf_statuses', 'name'],
        'donor_id1' => ['donors', 'donor_name'],
        'donor_id2' => ['donors', 'donor_name'],
        'donor_id3' => ['donors', 'donor_name'],
    ],
];

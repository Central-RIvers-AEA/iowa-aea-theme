<?php
/**
 * @see https://github.com/WordPress/gutenberg/blob/trunk/docs/reference-guides/block-api/block-metadata.md#render
 */

function using_external_api(){
  $use_api = get_option('staff_directory_use_external_api_enabled', 0);
  return $use_api == 1;
}

function filter_by_district_build(){
  $show_dist_build_filter = get_option('staff_directory_show_filter_by_dist_build', 1);
  return $show_dist_build_filter;
}

function filter_by_building(){
  $show_build_filter = get_option('staff_directory_show_filter_by_building', 1);
  return $show_build_filter;
}

function filter_by_content_area(){
  $filter_by_content_area_enabled = get_option('staff_directory_show_filter_by_content_area', 1);
  return $filter_by_content_area_enabled;
}
function filter_by_position(){
  $filter_by_position_enabled = get_option('staff_directory_show_filter_by_position', 1);
  return $filter_by_position_enabled;
}

function filter_by_location(){
  $filter_by_location_enabled = get_option('staff_directory_show_filter_by_location', 1);
  return $filter_by_location_enabled;
}

function staff_directory_notice(){
  $notice_link = get_option('staff_directory_notice_link', '');
  $notice_text = get_option('staff_directory_notice_text', '');

  if($notice_link == '' || $notice_text == ''){
    return '';
  }

  return "
    <div class='info-box'>
      <a href='$notice_link'>$notice_text</a>
    </div>
  ";
}

$context = [
  'staff' => [],
  'staffEndpoint' => '/wp-json/staff-directory/v1/employees',
  'searchablesEndpoint' => '/wp-json/staff-directory/v1/searchables',
  'districts' => [],
  'buildings' => [],
  'contentAreas' => [],
  'positions' => [],
  'loading' => true,
  'internal' => !using_external_api(),
];

$context['positions'] = StaffDirectory::get_positions();
$context['contentAreas'] = StaffDirectory::get_content_areas();
$context['districts'] = StaffDirectory::get_districts();
$context['buildings'] = StaffDirectory::get_buildings();
$context['locations'] = StaffDirectory::get_locations();

$context['include_location'] = StaffDirectory::include_location();

$staff = [];

$context['staff'] = $staff;
$context['perPage'] = get_option('staff_directory_per_page', 10);
$context['pageParam'] = 'currentPage';
$context['currentPage'] = $_REQUEST['currentPage'] ? esc_attr($_REQUEST['currentPage']) : 1;

$search = esc_attr($_GET['search'] ?? '');

?>

<div
  <?php echo get_block_wrapper_attributes(); ?>
  data-wp-interactive="iowa-aea-theme/staff-directory-search"
  <?php echo wp_interactivity_data_wp_context( $context ); ?>
  aria-live='polite'
  data-wp-init="callbacks.loadStaffData"
>
  <form class='staff-directory-search' data-wp-on--submit='actions.searchStaff' data-wp-init='callbacks.fillFormOptions'>
    <div class='staff-directory-search-input'>
      <label for='staff-name'>Name</label>
      <input type='text' id='staff-name' placeholder='Search staff...' name='staff-name' value="<?php echo $search; ?>" />
    </div>

    <?php if(filter_by_district_build()): ?>
      <div class='staff-directory-search-input'>
        <label for='school-district'>School District</label>
        <select id='school-district' name='school-district' data-wp-on--change='actions.filterBuildings'>
          <option value=''>Select a School District...</option>
        </select>
      </div>
    
      <?php if(filter_by_building()): ?>
        <div class='staff-directory-search-input'>
          <label for='school-building'>School Building</label>
          <select id='school-building' name='school-building' disabled>
            <option value=''>Select a District to view Buildings</option>
          </select>
        </div>
      <?php endif ?>
    <?php endif ?>

    <?php if(filter_by_content_area()) : ?>
      <div class='staff-directory-search-input'>
        <label for='content-area'>Content Area</label>
        <select id='content-area' name='content-area'>
          <option value=''>Select a Content Area...</option>
        </select>
      </div>
    <?php endif ?>

    <?php if(filter_by_position()) : ?>
      <div class='staff-directory-search-input'>
        <label for='position'>Position</label>
        <select id='position' name='position'>
          <option value=''>Select a Position...</option>
        </select>
      </div>
    <?php endif ?>

    <?php if(filter_by_location()) : ?>
      <div class='staff-directory-search-input'>
        <label for='location'>Location</label>
        <select id='location' name='location'>
          <option value=''>Select a location...</option>
        </select>
      </div>
    <?php endif ?>

    <div style='display: flex; gap: 1rem; margin-top: 1rem;'>
      <div class='wp-block-button is-style-aea-styled-button'>
        <button type='submit' class='staff-directory-search-btn staff-directory-search-submit wp-block-button__link wp-element-button'>Submit</button>
      </div>
      <div class='wp-block-button is-style-aea-styled-button'>
        <button type='button' class='staff-directory-search-btn staff-directory-search-reset wp-block-button__link wp-element-button' data-wp-on--click='actions.formReset'>Reset</button>
      </div>
    </div>

    <?php echo staff_directory_notice() ?>
</form>

  <div class='staff-directory-results' aria-live='polite'>
    <div class='pagination-links' data-wp-watch='callbacks.setupPagination'></div>
    <ul data-wp-watch='callbacks.renderStaffList' style='display: none'></ul>
    <div class='staff-directory-search-spinner' data-wp-class--hidden="!context.loading">
      <span class='spinner'>
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 200"><circle fill="var(--wp--preset--color--primary)" stroke="var(--wp--preset--color--primary)" stroke-width="15" r="15" cx="40" cy="65"><animate attributeName="cy" calcMode="spline" dur="2" values="65;135;65;" keySplines=".5 0 .5 1;.5 0 .5 1" repeatCount="indefinite" begin="-.4"></animate></circle><circle fill="var(--wp--preset--color--primary)" stroke="var(--wp--preset--color--primary)" stroke-width="15" r="15" cx="100" cy="65"><animate attributeName="cy" calcMode="spline" dur="2" values="65;135;65;" keySplines=".5 0 .5 1;.5 0 .5 1" repeatCount="indefinite" begin="-.2"></animate></circle><circle fill="var(--wp--preset--color--primary)" stroke="var(--wp--preset--color--primary)" stroke-width="15" r="15" cx="160" cy="65"><animate attributeName="cy" calcMode="spline" dur="2" values="65;135;65;" keySplines=".5 0 .5 1;.5 0 .5 1" repeatCount="indefinite" begin="0"></animate></circle></svg>
      </span>
    </div>
  </div>
</div>
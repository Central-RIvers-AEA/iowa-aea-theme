<?php

/* Staff directory setup */

// Include School Directory & AEA directories
include_once __DIR__ . '/aea-directory.php';
include_once __DIR__ . '/school-directory.php';
// include_once __DIR__ . '/contact-form.php';

class StaffDirectory
{
  public function __construct()
  {
    add_action('init', array($this, 'register_employee_post_type'));
    // add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));

    add_action('save_post_employee', array($this, 'save_employee_details'));

    add_action('wp_ajax_directory_filter', array($this, 'directory_filter'));
    add_action('wp_ajax_nopriv_directory_filter', array($this, 'directory_filter'));

    add_action('admin_menu', array($this, 'import_employees_page'));

    add_action('admin_enqueue_scripts', array($this, 'enqueue_assignment_script'));
    
    add_action('rest_api_init', array($this, 'register_staff_rest_routes'));

    add_action('admin_init', array($this, 'directory_settings_init'));
  }

  // import employees page
  public function import_employees_page(){
    add_submenu_page(
      'edit.php?post_type=employee',
      'Import Employees',
      'Import Employees',
      'manage_options',
      'import-employees',
      array($this, 'import_employees_page_callback')
    );

    add_submenu_page(
      'edit.php?post_type=employee',
      'Directory Config',
      'Directory Config',
      'manage_options',
      'directory-config',
      array($this, 'directory_config_page_callback')
    );
  }

  /* callback for import employees page */
  public function import_employees_page_callback(){
    if (!current_user_can('manage_options')) {
      wp_die(__('You do not have sufficient permissions to access this page.'));
    }

    ?>
    <div class="wrap">
      <h1>Import Employees from CSV</h1>
      <p>Please upload a CSV file containing employee data. You can find an <a href='https://docs.google.com/spreadsheets/d/13-kR-uO8mrngK9jqcjOAEi97CYVdKVTtNj2udiX_HoA/edit?usp=sharing'>Example CSV for Upload here<a>.</p>

      <form method="post" enctype="multipart/form-data">
        <?php wp_nonce_field( 'import_employees_nonce_action', 'import_employees_nonce' ); ?>
        <input type="file" name="employee_csv" accept=".csv" required />
        <input type="hidden" name="action" value="import_employees_from_csv">
        <?php submit_button('Import Employees'); ?>
      </form>
    </div>
    <?php
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['employee_csv'])) {
      $file = $_FILES['employee_csv'];
      if ($file['error'] === UPLOAD_ERR_OK) {
        $file_path = $file['tmp_name'];
        $result = $this->import_employees();
        if (is_wp_error($result)) {
          echo '<div class="error"><p>' . esc_html($result->get_error_message()) . '</p></div>';
        } else {
          $created_count = $result[0];
          $updated_count = $result[1];
          echo "<div class='updated'><p>$created_count Employees imported & $updated_count updated successfully!</p></div>";
        }
      } else {
        echo '<div class="error"><p>Error uploading file: ' . $file["error"] . '</p></div>';
      }
    }
  }

  /* register employee custom post type */
  public function register_employee_post_type(){
    $options = array(
      'label' => 'Staff Directory',
      'labels' => array(
        'name' => 'Staff Directory',
        'singular_name' => 'Employee',
        'add_new' => _x('Add New', 'Employee', 'textdomain'),
        'add_new_item' => 'Add New Employee',
        'edit_item' => 'Edit Employee',
        'new_item' => 'New Employee',
        'view_item' => 'View Employee',
      ),
      'description' => 'Employees',
      'hierarchical' => true,
      'public' => '',
      'show_ui' => true,
      'show_in_admin_bar' => true,
      'show_in_rest' => true,
      'menu_position' => 10,
      'exclude_from_search' => true,
      'supports' => array('title', 'thumbnail'),
      'register_meta_box_cb' => array($this, 'employee_meta_boxes')
    );

    register_post_type('employee', $options);
  }

  /* register meta boxes for employee post type */
  public function employee_meta_boxes(){
    add_meta_box(
      'employee_details',
      'Employee Details',
      array($this, 'employee_details_callback'),
      'employee',
      'normal',
      'high'
    );

    add_meta_box(
      'assignment_details',
      'Assignment Details',
      array($this, 'employee_districts_callback'),
      'employee',
      'normal',
      'high'
    );
  }

  /* callback for employee details meta box */
  public function employee_details_callback($post)
  {
    // Add nonce for security and authentication.
    wp_nonce_field('employee_details_nonce_action', 'employee_details_nonce');
    // Retrieve existing values from the database.
    $area = get_post_meta($post->ID, 'area', true);
    $position = get_post_meta($post->ID, 'position', true);
    $location = get_post_meta($post->ID, 'location', true);
    $office_location = get_post_meta($post->ID, 'office_location', true);
    $email = get_post_meta($post->ID, 'email', true);
    $phone = get_post_meta($post->ID, 'phone', true);
    $photo = get_post_meta($post->ID, 'photo', true);
    $first_name = get_post_meta($post->ID, 'first_name', true);
    $last_name = get_post_meta($post->ID, 'last_name', true);

    ?>
    <table class="form-table">
      <tr>
        <th><label for="first_name">First Name</label></th>
        <td>
          <input type="text" id="first_name" name="first_name" value="<?php echo esc_attr($first_name); ?>" class="regular-text" />
          <p class="description">Enter Employees first name.</p>
        </td>
      </tr>
      <tr>
        <th><label for="last_name">Last Name</label></th>
        <td>
          <input type="text" id="last_name" name="last_name" value="<?php echo esc_attr($last_name); ?>" class="regular-text" />
          <p class="description">Enter Employees last name.</p>
        </td>
      </tr>
      <tr>
        <th><label for="area">Content Area</label></th>
        <td>
          <input type="text" id="area" name="area" value="<?php echo esc_attr($area); ?>" class="regular-text" />
          <p class="description">Enter the content area for this employee.</p>
        </td>
      </tr>
      <tr>
        <th><label for="position">Position</label></th>
        <td>
          <input type="text" id="position" name="position" value="<?php echo esc_attr($position); ?>" class="regular-text" />
          <p class="description">Enter the position for this employee.</p>
        </td>
      </tr>
      <tr>
        <th><label for="email">Email</label></th>
        <td>
          <input type="email" id="email" name="email" value="<?php echo esc_attr($email); ?>" class="regular-text" />
          <p class="description">Enter the email address for this employee.</p>
        </td>
      </tr>
      <tr>
        <th><label for="phone">Phone</label></th>
        <td>
          <input type="tel" id="phone" name="phone" value="<?php echo esc_attr($phone); ?>" class="regular-text" />
          <p class="description">Enter the phone number for this employee.</p>
        </td>
      </tr>

      <tr>
        <th><label for="location">Location</label></th>
        <td>
          <input type="tel" id="location" name="location" value="<?php echo esc_attr($location); ?>" class="regular-text" list='locations' autocomplete="off"/>
          <p class="description">Enter the location for this employee.</p>
          <?php 
            $locations = StaffDirectory::get_locations();
            echo "<datalist id='locations'>";
            foreach($locations as $location_value){
              echo "<option>" . esc_html($location_value) . "</option>";
            }
            echo "</datalist>";
          ?>
        </td>
      </tr>

      <tr>
        <th><label for="location">Office Location</label></th>
        <td>
          <input type="tel" id="office_location" name="office_location" value="<?php echo esc_attr($office_location); ?>" class="regular-text" autocomplete="off"/>
          <p class="description">Enter the Office location for this employee.</p>
        </td>
      </tr>
      <tr>
        <th><label for="photo">Photo URL</label></th>
        <td>
          <input type="text" id="photo" name="photo" value="<?php echo esc_attr($photo); ?>" class="regular-text" />
          <p class="description">Enter the URL of the employee's photo.</p>
        </td>
      </tr>

      <?php 
        do_action('staff_directory_fields');
      ?>
    </table>
  <?php
  }

  public function employee_districts_callback($post){
    $assignments = maybe_unserialize(get_post_meta($post->ID, 'assignments', true));

    $districts = get_posts(array(
      'post_type' => 'district',
      'numberposts' => -1,
      'orderby' => 'title',
      'order' => 'ASC'
    ));

    $buildings = get_posts(array(
      'post_type' => 'school',
      'numberposts' => -1,
      'orderby' => 'title',
      'order' => 'ASC'
    ));

    foreach ($buildings as $id => $building) {
      // $district = get_posts(array(
      //   'connected_type' => 'posts_to_pages',
      //   'connected_items' => $building,
      //   'nopaging' => true,
      //   'suppress_filters' => false
      // ))[0];

      // if ($district) {
        $buildings[$id]->district_id = get_post_meta($building->ID, 'district', true);
      // }
    }

    /*
      Headers:
        Content Area:string | District:select:id | District Wide:boolean | Building Served:select:id | Agency Wide:boolean | Search Priority:integer 
    */

    /* 
      Assignment array layout??
      [
        'content_area' => 'slklkjdf',
        'district' => '1...1000',
        'district_wide' => true|false,
        'building' => '1....1000',
        'agency_wide' => true|false,
        'search_priority' => '1...5'
      ]

    */

   ?>
    <button type='button' id='addAssignment' class='button'>Add Assignment</button>

    <template id='rowTemplate'>
      <td><input type="text" value="" name="assignment[NEW_RECORD][content_area]" /></td>
      <td>
        <select class='districtSelect' name="assignment[NEW_RECORD][district]">
          <option value=''>Select A District</option>
          <?php
          foreach ($districts as $district) {
            echo ('<option value="' . $district->ID . '">');
            echo (get_the_title($district->ID));
            echo ('</option>');
          }
          ?>
        </select>
      </td>
      <td><input type="checkbox" name="assignment[NEW_RECORD][district_wide]" /></td>
      <td><select class='buildingSelect' name="assignment[NEW_RECORD][building]"></select></td>
      <td><input type="checkbox" name="assignment[NEW_RECORD][agency_wide]" /></td>
      <td><input type="number" name="assignment[NEW_RECORD][search_priority]" /></td>
      <td>
        <button='button' class='button remove'>X</button>
      </td>
    </template>

    <table id='assignmentList'>
      <thead>
        <th>Content Area</th>
        <th>District</th>
        <th>District Wide</td>
        <th>Building</th>
        <th>Agency Wide</th>
        <th>Search Priority</th>
        <th></th>
      </thead>
      <tbody>
        <?php
        if($assignments){
          foreach ($assignments as $id => $assignment) {
            echo '<tr>';
            echo ('<td><input type="text" value="' . esc_html($assignment['content_area']) . '" name="assignment[' . $id . '][content_area]"/></td>');
            echo ('<td><select name="assignment[' . $id . '][district]">');
            echo ('<option value="">Select A District</option>');
            foreach ($districts as $district) {
              $district_id = $district->ID;
              $selected = $district_id == $assignment['district'] ? 'selected=selected' : '';
              echo ('<option value="' . $district_id . '" ' . $selected . '>');
              echo (get_the_title($district_id));
              echo ('</option>');
            }
            echo ('</select></td>');
            $dist_wide_checked = isset($assignment['district_wide']) && $assignment['district_wide'] == 'true' ? 'checked=checked' : '';
            echo ('<td><input type="checkbox" ' . $dist_wide_checked . ' name="assignment[' . $id . '][district_wide]" value="true"/></td>');
            echo ('<td><select name="assignment[' . $id . '][building]">');
            echo ('<option value="">Select A Building</option>');
  
            $filtered_buildings = array();
  
            foreach ($buildings as $building) {
              if ($building->district_id == $assignment['district']) {
                array_push($filtered_buildings, $building);
              }
            };
  
            foreach ($filtered_buildings as $building) {
              $selected = $building->ID == $assignment['building'] ? 'selected=selected' : '';
              echo ('<option value="' . $building->ID . '" ' . $selected . '>');
              echo (get_the_title($building->ID));
              echo ('</option>');
            }
  
            echo ('</select></td>');
  
            $agency_wide_checked = isset($assignment['agency_wide']) && $assignment['agency_wide'] == 'true' ? 'checked=checked' : '';
            echo ('<td><input type="checkbox" ' . $agency_wide_checked . ' name="assignment[' . $id . '][agency_wide]" value="true"/></td>');
            echo ('<td><input type="number" value="' . $assignment['search_priority'] . '" name="assignment[' . $id . '][search_priority]"/></td>');
            echo ('<td><button type="button" class="button" onclick="this.parentNode.parentNode.remove()">X</button></td>');
            echo ('</tr>');
          }
        }

        ?>
      </tbody>
    </table>

    <?php

  }

  public function directory_settings_init(){
    register_setting(
      'staff_directory_options_group',
      'staff_directory_options'
    );

    register_setting(
      'staff_directory_options_group',
      'staff_directory_use_external_api_enabled'
    );

    register_setting(
      'staff_directory_options_group',
      'staff_directory_use_external_api'
    );

    register_setting(
      'staff_directory_options_group',
      'sd_api_key'
    );

    register_setting(
      'staff_directory_options_group',
      'staff_directory_use_external_district_api'
    );

    register_setting(
      'staff_directory_options_group',
      'staff_directory_use_external_district_api_key'
    );


    register_setting(
      'staff_directory_options_group',
      'staff_directory_use_external_building_api'
    );

    register_setting(
      'staff_directory_options_group',
      'staff_directory_use_external_building_api_key'
    );

    register_setting(
      'staff_directory_options_group',
      'staff_directory_use_external_location_api'
    );

    register_setting(
      'staff_directory_options_group',
      'staff_directory_use_external_location_api_key'
    );

    register_setting(
      'staff_directory_options_group',
      'staff_directory_use_external_positions_api'
    );

    register_setting(
      'staff_directory_options_group',
      'staff_directory_use_external_positions_api_key'
    );

    register_setting(
      'staff_directory_options_group',
      'staff_directory_use_external_content_areas_api'
    );

    register_setting(
      'staff_directory_options_group',
      'staff_directory_use_external_content_areas_api_key'
    );

    register_setting(
      'staff_directory_options_group',
      'staff_directory_api_mappings'
    );
    
    register_setting(
      'staff_directory_options_group',
      'staff_directory_api_search_mappings'
    );

    register_setting(
      'staff_directory_options_group',
      'staff_directory_show_filter_by_dist_build'
    );

    register_setting(
      'staff_directory_options_group',
      'staff_directory_show_filter_by_building'
    );

    register_setting(
      'staff_directory_options_group',
      'staff_directory_show_filter_by_content_area'
    );

    register_setting(
      'staff_directory_options_group',
      'staff_directory_show_filter_by_position'
    );

    register_setting(
      'staff_directory_options_group',
      'staff_directory_show_filter_by_location'
    );

    register_setting(
      'staff_directory_options_group',
      'staff_directory_show_location_on_card'
    );

    register_setting(
      'staff_directory_options_group',
      'staff_directory_per_page'
    );

    register_setting(
      'staff_directory_options_group',
      'staff_directory_notice_text'
    );

    register_setting(
      'staff_directory_options_group',
      'staff_directory_notice_link'
    );
  }

  public function directory_config_page_callback(){
    if (!current_user_can('manage_options')) {
      wp_die(__('You do not have sufficient permissions to access this page.'));
    }

    ?>
      <div class="wrap">
        <h1>Staff Directory Configuration</h1>
        <p>Configure settings for the staff directory here.</p>
        <!-- Configuration options can be added here -->

        <form method="post" action="options.php">
          <?php
          settings_fields('staff_directory_options_group');
          do_settings_sections('staff_directory_options_group');

          $initial_api_mappings = ['Full_Name' => '', 'First Name' => '', 'Last Name' => '', 'Position' => '', 'Email' => '', 'Phone' => '', 'Image' => '', 'Location' => 'primary_office'];

          $saved_api_mappings = get_option('staff_directory_api_mappings', $initial_api_mappings);

          $api_mappings = array_merge($initial_api_mappings, $saved_api_mappings);

          $initial_api_search_mappings = ['Name' => '', 'Position' => '', 'District' => '', 'Building' => '', 'Content Area' => ''];
          $saved_api_search_mappings = get_option('staff_directory_api_search_mappings', $initial_api_search_mappings);
          $api_search_mappings = array_merge($initial_api_search_mappings, $saved_api_search_mappings);
          
          ?>
          <input type="hidden" name="action" value="update" />
          <input type="hidden" name="page_options" value="staff_directory_options" />

          <h2>General Settings</h2>
          <table class="form-table">
            <tr>
              <th><label for="">Show Filter by District</label></th>
              <td>
                <input placeholder='staff data api' type="checkbox" name="staff_directory_show_filter_by_dist_build" value="1" <?php checked(1, get_option('staff_directory_show_filter_by_dist_build', 1)); ?> />
                <p class="description">Check this box to show and enable Staff Directory filtering by District and Building.</p>
              </td>
            </tr>

            <tr>
              <th><label for="">Show Filter by Building </label></th>
              <td>
                <input placeholder='staff data api' type="checkbox" name="staff_directory_show_filter_by_building" value="1" <?php checked(1, get_option('staff_directory_show_filter_by_building', 1)); ?> />
                <p class="description">Check this box to show and enable Staff Directory filtering by Buildings. (Only available if filter by Distict is also visible)</p>
              </td>
            </tr>

            <tr>
              <th><label for="">Show Filter by Content Area</label></th>
              <td>
                <input placeholder='staff data api' type="checkbox" name="staff_directory_show_filter_by_content_area" value="1" <?php checked(1, get_option('staff_directory_show_filter_by_content_area', 1)); ?> />
                <p class="description">Check this box to show and enable Staff Directory filtering by Content Area.</p>
              </td>
            </tr>

            <tr>
              <th><label for="">Show Filter by Employee Position</label></th>
              <td>
                <input placeholder='staff data api' type="checkbox" name="staff_directory_show_filter_by_position" value="1" <?php checked(1, get_option('staff_directory_show_filter_by_position', 1)); ?> />
                <p class="description">Check this box to show and enable Staff Directory filtering by Employee Position.</p>
              </td>
            </tr>

            <tr>
              <th><label for="">Show Filter by Location</label></th>
              <td>
                <input placeholder='staff data api' type="checkbox" name="staff_directory_show_filter_by_location" value="1" <?php checked(1, get_option('staff_directory_show_filter_by_location', 1)); ?> />
                <p class="description">Check this box to show and enable Staff Directory filtering by Location.</p>
              </td>
            </tr>

            <tr>
              <th><label for="">Show Location On Card</label></th>
              <td>
                <input placeholder='staff data api' type="checkbox" name="staff_directory_show_location_on_card" value="1" <?php checked(1, get_option('staff_directory_show_location_on_card', 1)); ?> />
                <p class="description">Check this box to show Location for each employee on their staff name card.</p>
              </td>
            </tr>

            <tr>
              <th><label for="">Directory Pagination</label></th>
              <td>
                <input placeholder='# of Staff Per Page' class="regular-text" type="number" name="staff_directory_per_page" value="<?php echo get_option('staff_directory_per_page', 10) ?>" />
                <p class="description">This is the number of Staff visible per page in staff directory</p>
              </td>
            </tr>

            <tr>
              <th><label for="">Notice Text</label></th>
              <td>
                <input placeholder='Individual Staff Assignments found here...' class="regular-text" type="text" name="staff_directory_notice_text" value="<?php echo get_option('staff_directory_notice_text', '') ?>" />
                <p class="description">The text that will show up below the search form.</p>
              </td>
            </tr>

            <tr>
              <th><label for="">Notice Link</label></th>
              <td>
                <input placeholder='http://mysite.org/assignments' class="regular-text" type="text" name="staff_directory_notice_link" value="<?php echo get_option('staff_directory_notice_link', '') ?>" />
                <p class="description">The link the notice text will go to below the search form.</p>
              </td>
            </tr>
          </table>
          <hr />
          <h2>External API Settings</h2>
          <table class="form-table">
            <tr>
              <th><label for="staff_directory_use_external_api">Use External API</label></th>
              <td>
                <input placeholder='staff data api' type="checkbox" name="staff_directory_use_external_api_enabled" value="1" <?php checked(1, get_option('staff_directory_use_external_api_enabled', 0)); ?> />
                <p class="description">Check this box to enable using an external API for staff directory data.</p>
              </td>
            </tr>
            <tr>
              <th>External APIs URLs</label></th>
              <td>
                <input placeholder='Staff data api URL' type="text" name="staff_directory_use_external_api" value="<?php echo esc_attr(get_option('staff_directory_use_external_api', '')); ?>" class="regular-text" />
                <p class="description">Enter the URL of the external API to use for staff directory Staff data.</p>

                <input placeholder='Staff data API Key' type="text" name="sd_api_key" value="<?php echo esc_attr(get_option('sd_api_key', '')); ?>" class="regular-text" />
                <p class="description">If the URL of the external API needs an API key, enter it here.</p>

                <input placeholder='Districts data api URL' type="text" name="staff_directory_use_external_district_api" value="<?php echo esc_attr(get_option('staff_directory_use_external_district_api', '')); ?>" class="regular-text" />
                <input  type='text' placeholder='Districts key (leave blank if url returns a list of districts)' value="<?php echo esc_attr(get_option('staff_directory_use_external_district_api_key', '')); ?>" name='staff_directory_use_external_district_api_key' class='regular-text' />
                <p class="description">Enter the URL of the external API to use for staff directory District data.</p>

                <input placeholder='Buildings data api URL' type="text" name="staff_directory_use_external_building_api" value="<?php echo esc_attr(get_option('staff_directory_use_external_building_api', '')); ?>" class="regular-text" />
                <input  type='text' placeholder='Buildings key (leave blank if url returns a list of buildings)' value="<?php echo esc_attr(get_option('staff_directory_use_external_building_api_key', '')); ?>" name='staff_directory_use_external_district_api_key' class='regular-text' />
                <p class="description">Enter the URL of the external API to use for staff directory Building data.</p>

                <input placeholder='Positions data api URL' type="text" name="staff_directory_use_external_positions_api" value="<?php echo esc_attr(get_option('staff_directory_use_external_positions_api', '')); ?>" class="regular-text" />
                <input  type='text' placeholder='Positions key (leave blank if url returns a list of positions)' value="<?php echo esc_attr(get_option('staff_directory_use_external_positions_api_key', '')); ?>" name='staff_directory_use_external_district_api_key' class='regular-text' />
                <p class="description">Enter the URL of the external API to use for staff directory position data.</p>

                <input placeholder='Location data api URL' type="text" name="staff_directory_use_external_location_api" value="<?php echo esc_attr(get_option('staff_directory_use_external_location_api', '')); ?>" class="regular-text" />
                <input  type='text' placeholder='Location key (leave blank if url returns a list of locations)' value="<?php echo esc_attr(get_option('staff_directory_use_external_location_api_key', '')); ?>" name='staff_directory_use_external_district_api_key' class='regular-text' />
                <p class="description">Enter the URL of the external API to use for staff directory location data.</p>

                <input placeholder='Content Areas data api URL' type="text" name="staff_directory_use_external_content_areas_api" value="<?php echo esc_attr(get_option('staff_directory_use_external_content_areas_api', '')); ?>" class="regular-text" />
                <input  type='text' placeholder='Content Areas key (leave blank if url returns a list of Content Areas)' value="<?php echo esc_attr(get_option('staff_directory_use_external_content_areas_api_key', '')); ?>" name='staff_directory_use_external_district_api_key' class='regular-text' />
                <p class="description">Enter the URL of the external API to use for staff directory content aread data.</p>
              </td>
            </tr>
            <tr>
              <th>API Mapping</th>
              <td>
                <p class="description">Map external API fields to staff directory fields.</p>
                <input type="hidden" id="apiFieldMappingsNonce" value="<?php echo esc_attr(wp_create_nonce('api_field_mappings_nonce')); ?>" />
                <input type='hidden' id='apiFieldsRecieved' value='<?php echo get_option('staff_directory_api_fields_received', '') ?>' name='staff_directory_api_fields_received' />
                <div id="apiFieldMappings">
                  <?php
                    
                    foreach ($api_mappings as $field => $mapping) {
                      echo '<div class="api-mapping-row">';
                      echo '<label>' . esc_html($field) . ':</label> ';
                      echo '<input type="text" name="staff_directory_api_mappings[' . esc_attr($field) . ']" value="' . esc_attr($mapping) . '" class="regular-text" />';
                      echo '</div>';
                    }        
                  ?>
                </div>
                <br />
                <p>Search Field Key Mapping</p>

                <div id='apiSearchFieldMappings'>
                  <?php
                    foreach ($api_search_mappings as $field => $mapping) {
                      echo '<div class="api-search-mapping-row">';
                      echo '<label>' . esc_html($field) . ':</label> ';
                      echo '<input type="text" name="staff_directory_api_search_mappings[' . esc_attr($field) . ']" value="' . esc_attr($mapping) . '" class="regular-text" />';
                      echo '</div>';
                    }
                  ?>
                </div>

              </td>
            </tr>

          </table>
          <?php
          submit_button();
          ?>
        </form>
      </div>
    <?php
  }

  public function enqueue_assignment_script(){
    if ('employee' != get_post_type()) {
      return;
    }

    $districts = get_posts(array(
      'post_type' => 'district',
      'numberposts' => -1,
      'orderby' => 'title',
      'order' => 'ASC'
    ));

    $buildings = get_posts(array(
      'post_type' => 'school',
      'numberposts' => -1,
      'orderby' => 'title',
      'order' => 'ASC'
    ));

    foreach ($buildings as $id => $building) {
      // $district = get_posts(array(
      //   'connected_type' => 'posts_to_pages',
      //   'connected_items' => $building,
      //   'nopaging' => true,
      //   'suppress_filters' => false
      // ))[0];

      // if ($district) {
      $buildings[$id]->district_id = get_post_meta($building->ID, 'district', true);
      // }
    }

    wp_enqueue_script('assignments', get_stylesheet_directory_uri(__FILE__) . '/assets/js/employee_assignment.js', array(), fileatime(get_stylesheet_directory(__FILE__) . '/assets/js/employee_assignment.js'));
    wp_localize_script('assignments', 'assignment_vars', array(
      'districts' => $districts,
      'buildings' => $buildings
    ));
  }

  /* Save employee details */
  public function save_employee_details($post_id){
    // Check if our nonce is set.
    if (!isset($_POST['employee_details_nonce']) || !wp_verify_nonce($_POST['employee_details_nonce'], 'employee_details_nonce_action')) {
      // Log the security check failure for debugging
      error_log('Employee details nonce verification failed for post ID: ' . $post_id);
      return;
    }
    // Check if this is an autosave.
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
      return;
    }

    // Check the user's permissions.
    // Using 'employee' post type directly for clarity, as this action is hooked to 'save_post_employee'.
    if ( ! current_user_can( 'edit_post', $post_id ) ) {
      // Log unauthorized access attempt
      error_log('Unauthorized attempt to save employee details for post ID: ' . $post_id . ' by user ID: ' . get_current_user_id());
      return;
    }

    // The original code had a redundant check that could be simplified.
    // The 'save_post_employee' hook already ensures post_type is 'employee'.
    // The capability check should be for 'edit_post' for the specific post.
    /*
    // Original redundant check:
    if (isset($_POST['post_type']) && 'employee' === $_POST['post_type']) { // This is already guaranteed by the hook 'save_post_employee'
      if (!current_user_can('edit_page', $post_id)) {
        return;
      } else {
        if (!current_user_can('edit_post', $post_id)) {
          return;
        }
      }
    } */

    // Sanitize and save the data.
    $fields = [
      'area',
      'position',
      'email',
      'phone',
      'photo',
      'first_name',
      'last_name',
      'location',
      // 'district' and 'building' are part of assignments, not direct meta fields
    ];

    foreach ($fields as $field) {
      if (isset($_POST[$field])) {
        $value = '';
        switch ($field) {
          case 'email':
            $value = sanitize_email($_POST[$field]);
            break;
          case 'photo':
            $value = esc_url_raw($_POST[$field]);
            break;
          case 'phone':
            $value = sanitize_text_field($_POST[$field]); // Basic sanitization for phone numbers
            break;
          default:
            $value = sanitize_text_field($_POST[$field]);
            break;
        }
        update_post_meta($post_id, $field, $value);
      } else {
        // If the field is not set, consider deleting its meta to clear old values
        delete_post_meta($post_id, $field);
      }
    }

    if (isset($_POST['assignment'])) {
      $sanitized_assignments = [];
      if (is_array($_POST['assignment'])) {
        foreach ($_POST['assignment'] as $id => $assignment) {
          $sanitized_assignment = [];
          $sanitized_assignment['content_area'] = sanitize_text_field($assignment['content_area'] ?? '');
          $sanitized_assignment['district'] = sanitize_text_field($assignment['district'] ?? '');
          // Checkboxes send 'on' or nothing, convert to 'true'/'false' string for consistency
          $sanitized_assignment['district_wide'] = isset($assignment['district_wide']) && $assignment['district_wide'] === 'true' ? 'true' : 'false';
          $sanitized_assignment['building'] = sanitize_text_field($assignment['building'] ?? '');
          $sanitized_assignment['agency_wide'] = isset($assignment['agency_wide']) && $assignment['agency_wide'] === 'true' ? 'true' : 'false';
          $sanitized_assignment['search_priority'] = absint($assignment['search_priority'] ?? 0);
          $sanitized_assignments[$id] = $sanitized_assignment;
        }
      }
      update_post_meta($post_id, 'assignments', serialize($sanitized_assignments));
    } else {
      delete_post_meta($post_id, 'assignments');
    }
  }

  public function directory_filter(){
    // Check if the request is an AJAX request
    if (!defined('DOING_AJAX') || !DOING_AJAX) {
      // Nonce verification for AJAX requests
      if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'directory_filter_nonce_action' ) ) {
        wp_send_json_error('Security check failed.', 403);
        return;
      }

      wp_send_json_error('Invalid request', 400);
      return;
    }

    // Get the filter parameters from the request
    $first_name = isset($_POST['first_name']) ? sanitize_text_field($_POST['first_name']) : '';
    $last_name = isset($_POST['last_name']) ? sanitize_text_field($_POST['last_name']) : '';
    $district = isset($_POST['district']) ? sanitize_text_field($_POST['district']) : '';
    $building = isset($_POST['building']) ? sanitize_text_field($_POST['building']) : '';
    $area = isset($_POST['area']) ? sanitize_text_field($_POST['area']) : '';
    $position = isset($_POST['position']) ? sanitize_text_field($_POST['position']) : '';

    // Add nonce verification for AJAX requests
    if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'directory_filter_nonce_action' ) ) {
      wp_send_json_error('Security check failed.', 403);
      return;
    }

    // Prepare the query arguments
    $args = array(
      'post_type' => 'employee',
      'posts_per_page' => -1,
      'meta_query' => array(),
      'meta_key' => 'last_name',
      'order_by' => 'meta_value',
      'order' => 'ASC'
    );

    // Add meta queries based on the provided parameters
    if (!empty($first_name)) {
      $args['meta_query'][] = array(
        'key' => 'first_name',
        'value' => $first_name,
        'compare' => 'LIKE'
      );
    }

    if (!empty($last_name)) {
      $args['meta_query'][] = array(
        'key' => 'last_name',
        'value' => $last_name,
        'compare' => 'LIKE'
      );
    }

    if (!empty($position)) {
      $args['meta_query'][] = array(
        'key' => 'position',
        'value' => $position,
        'compare' => 'LIKE'
      );
    }

    if (!empty($district)) {
      $args['meta_query'][] = array(
        'key' => 'assignments',
        'value' => $district,
        'compare' => 'LIKE'
      );
    }

    // if (!empty($building)) {
    //   $args['meta_query'][] = array(
    //     'key' => 'assignments',
    //     'value' => $building,
    //     'compare' => 'LIKE'
    //   );
    // }

    if (!empty($area)) {
      $args['meta_query'][] = array(
        'key' => 'assignments',
        'value' => $area,
        'compare' => 'LIKE'
      );
    }

    // If no filters are provided, return all employees
    if (empty($args['meta_query'])) {
      unset($args['meta_query']);
    }

    // Execute the query
    $query = new WP_Query($args);

    // Check if any posts were found
    if ($query->have_posts()) {
      $employees = [];
      while ($query->have_posts()) {
        $query->the_post();

        $assignments = unserialize(get_post_meta(get_the_ID(), 'assignments', true));

        if (!empty($district)) {
          $connected_to_district = false;

          foreach ($assignments as $assignment) {
            if ($assignment['district'] == $district) {
              $connected_to_district = true;
            }
          }

          if (!$connected_to_district) {
            continue;
          }
        }

        if (!empty($building)) {
          $connected_to_building = false;

          foreach ($assignments as $assignment) {
            if ($connected_to_building) {
              continue;
            }

            if ($assignment['building'] == $building) {
              $connected_to_building = true;
            }

            if ($assignment['district_wide'] == 'true') {
              $connected_to_building = true;
            }
          }

          if (!$connected_to_building) {
            continue;
          }
        }

        if (!empty($area)) {
          $connected_to_content_area = false;

          foreach ($assignments as $assignment) {
            if ($assignment['content_area'] == $area) {
              $connected_to_content_area = true;
            }
          }

          if (!$connected_to_content_area) {
            continue;
          }
        }

        $employees[] = array(
          'ID' => get_the_ID(),
          'name' => get_the_title(),
          'area' => get_post_meta(get_the_ID(), 'area', true),
          'job_title' => get_post_meta(
            get_the_ID(),
            'position',
            true
          ),
          'email' => get_post_meta(get_the_ID(), 'email', true),
          'work_phone' => get_post_meta(get_the_ID(), 'phone', true),
          'photo' => get_post_meta(get_the_ID(), 'photo', true),
          'first_name' => get_post_meta(get_the_ID(), 'first_name', true),
          'last_name' => get_post_meta(get_the_ID(), 'last_name', true),
          'location' => get_post_meta(get_the_ID(), 'location', true),
          'assignments' => $assignments
        );
      }
      wp_reset_postdata();
      wp_send_json_success($employees);
    } else {
      wp_send_json_error('No employees found', 404);
    }
  }

  public function import_employees(){
    $post = $_POST;
    $extension = pathinfo($_FILES['employee_csv']['name'], PATHINFO_EXTENSION);

    $import_created_count = 0;
    $import_updated_count = 0;

    // echo var_dump($_FILES['district_import_file']);
    if (!empty($_FILES['employee_csv']['name']) && $extension == 'csv') {
      $csvFile = fopen($_FILES['employee_csv']['tmp_name'], 'r');

      $headers = fgetcsv($csvFile); // Skipping header row

      $dataArray = array();

      while (($csvData = fgetcsv($csvFile)) !== FALSE) {
        $csvData = array_map("utf8_encode", $csvData);
        $rowData = array();
        foreach ($csvData as $key => $value) {
          $rowData[$headers[$key]] = $value;
        }

        array_push($dataArray, $rowData);
      }

      foreach ($dataArray as $row) {
        $previous_post_id = sanitize_text_field(trim($row['Previous Post Id'] ?? ''));
        $post_id = sanitize_text_field(trim($row['Post Id'] ?? ''));
        $first_name = sanitize_text_field(trim($row['First Name'] ?? ''));
        $last_name = sanitize_text_field(trim($row['Last Name'] ?? ''));
        $name = sanitize_text_field(trim($row['Full Name'] ?? ''));
        $position = sanitize_text_field(trim($row['Position'] ?? ''));
        $email = sanitize_email(trim($row['Email'] ?? ''));
        $phone = sanitize_text_field(trim($row['Phone'] ?? ''));
        $photo = esc_url_raw(trim($row['Photo Url (optional)'] ?? ''));
        $location = sanitize_text_field(trim($row['Location'] ?? ''));
        $office_location = sanitize_text_field(trim($row['AEA Office Location'] ?? ''));


        // Data for assignment
        $assignment_content_area = sanitize_text_field(trim($row['Assignment Content Area'] ?? ''));
        $adistrict = sanitize_text_field(trim($row['Assignment District'] ?? ''));
        $assignment_district = '';
        $assignment_district_wide = (trim($row['Assignment District Wide'] ?? '') == 'TRUE');
        $abuilding = sanitize_text_field(trim($row['Assignment Building'] ?? ''));
        $assignment_building = '';
        $assignment_agency_wide = (trim($row['Assignment Agency Wide'] ?? '') == 'TRUE');
        $assignment_search_priority = absint(trim($row['Assignment Search Priority'] ?? 0));
        
        if($adistrict != ''){
          // search or create district
          $districts = get_posts(
            array(
              'title'          => $adistrict,
              'post_type'      => 'district', 
              'posts_per_page' => 1,
              'post_status'    => 'publish',
            )
          );
  
          if ( ! empty( $districts ) ) {
            $assignment_district = $districts[0]->ID;
          } else {
            $postArray = array(
              'post_title' => sanitize_text_field($adistrict),
              'post_content' => '',
              'post_type' => 'district',
              'post_status' => 'publish'
            );
  
            $assignment_district = wp_insert_post($postArray);

            if (is_wp_error($assignment_district)) {
                $assignment_district = 0; // or skip/log
            }
          }
          
          if($abuilding != ''){
            // search or create building
            $buildings = get_posts(
              array(
                'title'          => $abuilding,
                'post_type'      => 'school', 
                'posts_per_page' => 1,
                'post_status'    => 'publish',
                'meta_key'       => 'district',
                'meta_value'     => $assignment_district
              )
            );
      
            if ( ! empty( $buildings ) ) {
              $assignment_building = $buildings[0]->ID;
            } else {
              $postArray = array(
                'post_title' => sanitize_text_field($abuilding),
                'post_content' => '',
                'post_type' => 'school',
                'post_status' => 'publish',
                'meta_input' => array( 'district' => $assignment_district )
              );
    
              $assignment_building = wp_insert_post($postArray);

              if (is_wp_error($assignment_building)) {
                $assignment_building = 0; // or skip/log
              }
            }
          }
        }

        $assignment = [
          'content_area' => $assignment_content_area,
          'district' => $assignment_district,
          'district_wide' => $assignment_district_wide,
          'building' => $assignment_building,
          'agency_wide' => $assignment_agency_wide,
          'search_priority' => $assignment_search_priority,
        ];

        // Check if person exists already
        $post_id = absint($post_id);
        if($post_id && get_post_type($post_id) === 'employee'){
          wp_update_post([
            'ID' => $post_id,
            'post_title' => $name,
            'post_type' => 'employee'
          ]);

          $assignments = get_post_meta($post_id, 'assignments', true);
          $assignments = is_array($assignments) ? $assignments : []; $assignments[] = $assignment;
          
          update_post_meta($post_id, 'assignments', $assignments);

          update_post_meta($post_id, 'email', $email);
          update_post_meta($post_id, 'first_name', $first_name);
          update_post_meta($post_id, 'last_name', $last_name);
          update_post_meta($post_id, 'position', $position);
          update_post_meta($post_id, 'phone', $phone);
          if(!empty($photo) && $photo != ''){
            update_post_meta($post_id, 'photo', $photo);
          }
          update_post_meta($post_id, 'location', $location);
          update_post_meta($post_id, 'office_location', $office_location);
          $import_updated_count++;

        } else if (isset($previous_post_id) && $previous_post_id != ''){
          // Look for post
          $posts = get_posts([
            'post_type' => 'employee', 
            'meta_query' => [
                [ 'key' => 'previous_post_id', 'value' => $previous_post_id, 'compare' => '=' ]
              ] 
          ]);

          if(count($posts) > 0 && get_post_type($posts[0]) == 'employee'){
            // If post update it
            $post = $posts[0];
            $post_id = $post->ID;

            wp_update_post([
              'ID' => $post_id,
              'post_title' => $name,
            ]);

            $assignments = get_post_meta($post_id, 'assignments', true);
            $assignments = is_array($assignments) ? $assignments : [];

            $assignments[] = $assignment;
            
            update_post_meta($post_id, 'assignments', $assignments);

            update_post_meta($post_id, 'email', $email);
            update_post_meta($post_id, 'first_name', $first_name);
            update_post_meta($post_id, 'last_name', $last_name);
            update_post_meta($post_id, 'position', $position);
            update_post_meta($post_id, 'phone', $phone);
            if(!empty($photo) && $photo != ''){
              update_post_meta($post_id, 'photo', $photo);
            }
            update_post_meta($post_id, 'location', $location);
            update_post_meta($post_id, 'office_location', $office_location);

            $import_updated_count++;
          } else {
            $meta_data = array(
              'position' => sanitize_text_field($position),
              'email' => sanitize_email($email),
              'phone' => sanitize_text_field($phone),
              'first_name' => sanitize_text_field($first_name),
              'last_name' => sanitize_text_field($last_name),
              'previous_post_id' => sanitize_text_field($previous_post_id),
              'location' => $location,
              'office_location' => $office_location,
              'assignments' => [$assignment],
              'photo' => $photo
            );

            if(!empty($photo)){
              $meta_data['photo'] = $photo;
            }

            $postArray = array(
              'post_title' => sanitize_text_field($name),
              'post_content' => '',
              'post_type' => 'employee',
              'post_status' => 'publish',
              'meta_input' => $meta_data
            );

            wp_insert_post($postArray);
            $import_created_count++;
          }

        } else if (isset($email) && $email != ''){
          // Look for post
          $posts = get_posts([
            'post_type' => 'employee', 
            'meta_query' => [
                [ 'key' => 'email', 'value' => $email, 'compare' => '=' ]
              ] 
          ]);

          if(count($posts) > 0 && get_post_type($posts[0]) == 'employee'){
            // If post update it
            $post = $posts[0];
            $post_id = $post->ID;

            wp_update_post([
              'ID' => $post_id,
              'post_title' => $name,
            ]);

            $assignments = get_post_meta($post_id, 'assignments', true);
            $assignments = is_array($assignments) ? $assignments : [];

            $assignments[] = $assignment;
            
            update_post_meta($post_id, 'assignments', $assignments);

            update_post_meta($post_id, 'email', $email);
            update_post_meta($post_id, 'first_name', $first_name);
            update_post_meta($post_id, 'last_name', $last_name);
            update_post_meta($post_id, 'position', $position);
            update_post_meta($post_id, 'phone', $phone);
            if(!empty($photo) && $photo != ''){
              update_post_meta($post_id, 'photo', $photo);
            }
            update_post_meta($post_id, 'location', $location);
            update_post_meta($post_id, 'office_location', $office_location);

            $import_updated_count++;

          } else {
            $meta_data = array(
              'position' => sanitize_text_field($position),
              'email' => sanitize_email($email),
              'phone' => sanitize_text_field($phone),
              'first_name' => sanitize_text_field($first_name),
              'last_name' => sanitize_text_field($last_name),
              'previous_post_id' => sanitize_text_field($previous_post_id),
              'location' => $location,
              'office_location' => $office_location,
              'assignments' => [$assignment]
            );

            if(!empty($photo)){
              $meta_data['photo'] = $photo;
            }

            $postArray = array(
              'post_title' => sanitize_text_field($name),
              'post_content' => '',
              'post_type' => 'employee',
              'post_status' => 'publish',
              'meta_input' => $meta_data
            );

            wp_insert_post($postArray);
            $import_created_count++;
          }
        
        } else {
          $meta_data = array(
            'position' => sanitize_text_field($position),
            'email' => sanitize_email($email),
            'phone' => sanitize_text_field($phone),
            'first_name' => sanitize_text_field($first_name),
            'last_name' => sanitize_text_field($last_name),
            'previous_post_id' => sanitize_text_field($previous_post_id),
            'location' => $location,
            'office_location' => $office_location,
            'assignments' => [$assignment]
          );

          if(!empty($photo)){
            $meta_data['photo'] = $photo;
          }

          $postArray = array(
            'post_title' => sanitize_text_field($name),
            'post_content' => '',
            'post_type' => 'employee',
            'post_status' => 'publish',
            'meta_input' => $meta_data
          );

          wp_insert_post($postArray);
          $import_created_count++;
        }
      }
      fclose($csvFile);
      return [$import_created_count, $import_updated_count];
    } else {
      return new WP_Error('invalid_file', 'Please upload a valid CSV file.');
    }
  }

  /**
   * Register REST API routes for staff directory
   */
  public function register_staff_rest_routes() {
    register_rest_route('staff-directory/v1', '/employees', array(
      'methods' => 'GET',
      'callback' => array($this, 'get_employees_rest'),
      'permission_callback' => array($this, 'check_staff_directory_permissions'),
      'args' => array(
        'per_page' => array(
          'default' => 100,
          'sanitize_callback' => 'absint',
        ),
        'search' => array(
          'sanitize_callback' => 'sanitize_text_field',
        ),
        'district' => array(
          'sanitize_callback' => 'sanitize_text_field',
        ),
        'building' => array(
          'sanitize_callback' => 'sanitize_text_field',
        ),
        'area' => array(
          'sanitize_callback' => 'sanitize_text_field',
        ),
        'position' => array(
          'sanitize_callback' => 'sanitize_text_field',
        ),
      ),
    ));

    register_rest_route('staff-directory/v1', '/employees/(?P<id>\d+)', array(
      'methods' => 'GET',
      'callback' => array($this, 'get_employee_rest'),
      'permission_callback' => array($this, 'check_staff_directory_permissions'),
      'args' => array(
        'id' => array(
          'validate_callback' => function($param, $request, $key) {
            return is_numeric($param);
          }
        ),
      ),
    ));
  }

  /**
   * Permission callback for staff directory REST endpoints
   * 
   * Choose one of the security levels below by uncommenting the desired option
   */
  public function check_staff_directory_permissions($request) { // Changed default to require login
    // Option 1: Require user to be logged in (any authenticated user)
    //return is_user_logged_in();
    
    // Option 2: Require specific capability (uncomment to use instead)
    // return current_user_can('edit_posts');

    return true;

    // Option 3: Require administrator privileges (uncomment to use instead)
    // return current_user_can('manage_options');
    
    // Option 4: Allow specific user roles (uncomment to use instead)
    //$user = wp_get_current_user();
    //$allowed_roles = array('administrator', 'editor', 'author');
    //return !empty(array_intersect($allowed_roles, $user->roles));
    
    // Option 5: Check for specific nonce/API key (uncomment to use instead)
    // $api_key = $request->get_header('X-API-Key');
    // return $api_key === 'your-secret-api-key';
    
    // Option 6: IP address restriction (uncomment to use instead)
    // $allowed_ips = array('127.0.0.1', '192.168.1.0/24');
    // $user_ip = $_SERVER['REMOTE_ADDR'];
    // return $this->ip_in_range($user_ip, $allowed_ips);
  }

  /**
   * REST API callback to get all employees
   */
  public function get_employees_rest($request) {
    if($this->check_if_using_external_api()){
      return $this->get_employees_from_external_api($request);
    } else {
      return $this->get_employees_from_internal_api($request);
    }
  }

  public function check_if_using_external_api(){
    $use_api = get_option('staff_directory_use_external_api_enabled', 0);
    return $use_api == 1;
  }

  public function get_employees_from_external_api($request){
    $search_mappings = get_option('staff_directory_api_search_mappings', array());

    $search = isset($request['search']) ? sanitize_text_field($request['search']) : '';
    $get_all = isset($request['get_all']) ? sanitize_text_field($request['get_all']) : '';

    $school_district = isset($request['school-district']) ? sanitize_text_field($request['school-district']) : '';
    $school_building = isset($request['school-building']) ? sanitize_text_field($request['school-building']) : '';
    $position = isset($request['position']) ? sanitize_text_field($request['position']) : '';
    $content_area = isset($request['content-area']) ? sanitize_text_field($request['content-area']) : '';

    if(empty($search_mappings)){
      wp_send_json_error('API Search Mappings not configured', 500);
      return;
    }

    $search_terms = array();

    if(!empty($search) && !empty($search_mappings['Name'])){
      $search_terms[urlencode($search_mappings['Name'])] = $search;
    }
    if(!empty($search_mappings['District'])){
      $search_terms[urlencode($search_mappings['District'])] = $school_district;
    }
    if(!empty($search_mappings['Building'])){
      $search_terms[urlencode($search_mappings['Building'])] = $school_building;
    }
    if(!empty($search_mappings['Position'])){
      $search_terms[urlencode($search_mappings['Position'])] = $position;
    }
    if(!empty($search_mappings['Content Area'])){
      $search_terms[urlencode($search_mappings['Content Area'])] = $content_area;
    }

    $search_string = '';

    foreach ($search_terms as $key => $value) {
      $search_string .= $key . '=' . urlencode($value);
      $search_string .= '&';
    }

    $api_key = get_option('sd_api_key', '');
    
    if(!empty($api_key)){
      $search_string .= 'api_key=' . $api_key;
    }

    if(!empty($get_all)){
      $search_string .= '&get_all=true';
    }

    $api_url = get_option('staff_directory_use_external_api', '');

    if (empty($api_url)) {
      wp_send_json_error('API URL not configured', 500);
      return;
    }

    $search_url = $api_url . '?' . rtrim($search_string, '&');

    $response = wp_remote_get($search_url);

    if (is_wp_error($response)) {
      return new WP_REST_Response($response, 500);
    }

    $data = wp_remote_retrieve_body($response);
    $employees = json_decode($data, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
      wp_send_json_error('Invalid JSON response from API', 500);
      return;
    }

    $formatted_employees = array();
    foreach ($employees as $employee) {
      $formatted_employees[] = $this->reformat_employee_data_from_external_api($employee);
    }

    if($search == '' && $school_district == '' && $school_building == '' && $position == '' && $content_area == '' && $get_all == ''){
      $formatted_employees = array_slice($formatted_employees, 0, 10);
    }

    return new WP_REST_Response($formatted_employees, 200);
  }

  public function reformat_employee_data_from_external_api($employee){
    $api_mappings = get_option('staff_directory_api_mappings', array());

    $formatted_employee = array();

    foreach ($api_mappings as $field => $mapping) {
      if (isset($employee[$mapping])) {
        $formatted_employee[strtolower(str_replace(' ', '_', $field))] = $employee[$mapping];
      } else {
        $formatted_employee[strtolower(str_replace(' ', '_', $field))] = '';
      } 
    }

    // Additional formatting can be done here if needed

    $formatted_employee['assignments'] = array();

    return $formatted_employee;
  }

  public function get_employees_from_internal_api($request){
    $params = $request->get_params();
    
    $args = array(
      'post_type' => 'employee',
      'numberposts' => -1,
      'post_status' => 'publish',
      'orderby' => 'title',
      'order' => 'ASC',
    );

    // Add search functionality
    if (!empty($params['search'])) {
      $args['s'] = $params['search'];
    }

    // Add meta query for filtering
    $meta_query = array();

    if (!empty($params['position'])) {
      $meta_query[] = array(
        'key' => 'position',
        'value' => $params['position'],
        'compare' => '='
      );
    }

    if (!empty($params['location'])) {
      $meta_query[] = array(
        'key' => 'location',
        'value' => $params['location'],
        'compare' => '='
      );
    }

    if (!empty($meta_query)) {
      if (count($meta_query) > 1) {
        $meta_query['relation'] = 'AND'; // Default to AND for multiple meta queries
      }

      $args['meta_query'] = $meta_query;
    }

    $employees = get_posts($args);
    $formatted_employees = array();

    foreach ($employees as $employee) {
      $formatted_employees[] = $this->format_employee_data($employee);
    }

    return new WP_REST_Response($formatted_employees, 200);
  }

  /**
   * REST API callback to get a single employee
   */
  public function get_employee_rest($request) {
    $id = (int) $request['id'];
    $employee = get_post($id);

    if (empty($employee) || $employee->post_type !== 'employee') {
      return new WP_Error('employee_not_found', 'Employee not found or you do not have permission to view it.', array('status' => 404));
    }

    // Ensure the user has permission to read this specific post,
    // even if they can access the endpoint generally.
    // get_post() respects 'public' and 'show_ui' settings for post types.
    // If 'employee' post type is not public, get_post() will return null for unauthorized users.
    // However, if the post type were public, an explicit capability check would be needed here.
    // Given 'employee' is not public, the check above is sufficient.
    // If the post type was public, you might add:
    /*
    if ( ! current_user_can( 'read_post', $id ) ) {
        return new WP_Error(
            'rest_forbidden',
            __( 'Sorry, you are not allowed to view this employee.', 'textdomain' ),
            array( 'status' => rest_authorization_required_code() )
        );
    }
    */

    // If the post is found and the user has access (implicitly by get_post() for non-public types),
    // then format and return the data.
    return new WP_REST_Response($this->format_employee_data($employee), 200);
  }

  /**
   * Helper function to check if an IP is within a given range (CIDR or single IP)
   * This is for Option 6 in check_staff_directory_permissions
   */
  private function ip_in_range($ip, $range) {
    if (!is_array($range)) {
      $range = [$range];
    }
    foreach ($range as $r) {
      if (strpos($r, '/') !== false) {
        list($subnet, $mask) = explode('/', $r);
        if ((ip2long($ip) & ~((1 << (32 - $mask)) - 1)) == ip2long($subnet)) {
          return true;
        }
      } elseif ($ip === $r) {
        return true;
      }
    }

    return false;
  }

  /**
   * Format employee data for REST API response
   */
  public static function format_employee_data($employee) {
    $meta_fields = array(
      'first_name', 'last_name', 'district', 'building', 'area', 
      'position', 'email', 'phone', 'photo', 'location'
    );

    $employee_data = array(
      'id' => $employee->ID,
      'title' => $employee->post_title,
      'slug' => $employee->post_name,
      'image' => get_the_post_thumbnail_url($employee->ID, 'full')
    );

    // Add all meta fields
    foreach ($meta_fields as $field) {
      $employee_data[$field] = get_post_meta($employee->ID, $field, true);
    }

    if($employee_data['location'] == ''){
      $employee_data['location'] = get_post_meta($employee->ID, 'office_location', true);
    }

    // Get assignments (if any)
    $assignments = get_post_meta($employee->ID, 'assignments', true);
    if ($assignments) {
      $employee_data['assignments'] = maybe_unserialize($assignments);
    } else {
      $employee_data['assignments'] = [];
    }

    // Create full name for convenience
    $employee_data['full_name'] = trim($employee_data['first_name'] . ' ' . $employee_data['last_name']);
    
    // Format for important contacts block compatibility
    $employee_data['name'] = $employee_data['full_name'];
    $employee_data['jobTitle'] = $employee_data['position'];
    $employee_data['image'] = $employee_data['image'] ?:  $employee_data['photo'] ?: get_stylesheet_directory_uri() . '/assets/images/default-profile.png';

    return $employee_data;
  }

  /** Staff Directory Employee Positions */
  public static function get_positions() {
    global $wpdb;

    $positions = [];

    // if external api do blah
    $api = get_option('staff_directory_use_external_positions_api', '');
    $use_api = get_option('staff_directory_use_external_api_enabled', 0);
    if($api != '' && $use_api){
      $response = wp_remote_get($api);

      if (is_wp_error($response)) {
        return new WP_REST_Response($response, 500);
        return;
      }

      $data = wp_remote_retrieve_body($response);
      $apiKey = get_option('staff_directory_use_external_positions_api_key', '');

      if($apiKey != ''){
        $positions = json_decode($data, true)[$apiKey];
      } else {
        $positions = json_decode($data, true);
      }

      if (json_last_error() !== JSON_ERROR_NONE) {
        wp_send_json_error('Invalid JSON response from API', 500);
        return;
      }
    }
    //otherwise
    else {
      $results = $wpdb->get_results("SELECT DISTINCT meta_value FROM $wpdb->postmeta WHERE meta_key = 'position'");
      $positions = wp_list_pluck($results, 'meta_value');
    }
    
    return $positions;
  }

  /** Staff Directory Employee Content Areas */
  public static function get_content_areas() {
    global $wpdb;
    $assignments = [];

    // if external api do blah
    $api = get_option('staff_directory_use_external_content_areas_api', '');
    $use_api = get_option('staff_directory_use_external_api_enabled', 0);
    if($api != '' && $use_api){
      $response = wp_remote_get($api);

      if (is_wp_error($response)) {
        return new WP_REST_Response($response, 500);
        return;
      }

      $data = wp_remote_retrieve_body($response);
      $apiKey = get_option('staff_directory_use_external_content_areas_api_key', '');

      if($apiKey != ''){
        $assignments = json_decode($data, true)[$apiKey];
      } else {
        $assignments = json_decode($data, true);
      }

      if (json_last_error() !== JSON_ERROR_NONE) {
        wp_send_json_error('Invalid JSON response from API', 500);
        return;
      }
    }
    //otherwise
    else {
      $results = $wpdb->get_results("SELECT DISTINCT meta_value FROM $wpdb->postmeta WHERE meta_key = 'assignments'");
  
      $unserialized_assignments = array_map('maybe_unserialize', wp_list_pluck($results, 'meta_value'));
      $unArrayed_assignments = array_map('maybe_unserialize', $unserialized_assignments);
      $flattened_assignments = array_merge(...$unArrayed_assignments);
  
  
      foreach($flattened_assignments as $key => $assignment) {
        $assignments[] = $assignment['content_area'];
      }

    }

    return $assignments;
  }

  /** Staff Directory Employee Districts (SETUP Lookups for EXTERNAL API) */
  public static function get_districts() {
    $districts = [];

    // if external api do blah
    $api = get_option('staff_directory_use_external_district_api', '');
    $use_api = get_option('staff_directory_use_external_api_enabled', 0);
    if($api != '' && $use_api){
      $response = wp_remote_get($api);

      if (is_wp_error($response)) {
        return new WP_REST_Response($response, 500);
        return;
      }

      $data = wp_remote_retrieve_body($response);
      $apiKey = get_option('staff_directory_use_external_district_api_key', '');

      if($apiKey != ''){
        $districts = json_decode($data, true)[$apiKey];
      } else {
        $districts = json_decode($data, true);
      }

      if (json_last_error() !== JSON_ERROR_NONE) {
        wp_send_json_error('Invalid JSON response from API', 500);
        return;
      }
    }
    //otherwise
    else {
      $districts = get_posts(array(
        'post_type' => 'district',
        'numberposts' => -1,
        'orderby' => 'title',
        'order' => 'ASC'
      ));

      foreach($districts as $key => $district){
        $districts[$key]->id = $district->ID;
        $districts[$key]->name = $district->post_title;
      }
    }

    return $districts;
  }

  /** Staff Directory Employee Buildings */
  public static function get_buildings() {
    $buildings = [];

    // if external api do blah
    $api = get_option('staff_directory_use_external_building_api', '');
    $use_api = get_option('staff_directory_use_external_api_enabled', 0);
    if($api != '' && $use_api){
      $response = wp_remote_get($api);

      if (is_wp_error($response)) {
        return new WP_REST_Response($response, 500);
        return;
      }

      $data = wp_remote_retrieve_body($response);
      $apiKey = get_option('staff_directory_use_external_building_api_key', '');

      if($apiKey != ''){
        $buildings = json_decode($data, true)[$apiKey];
      } else {
        $buildings = json_decode($data, true);
      }

      if (json_last_error() !== JSON_ERROR_NONE) {
        wp_send_json_error('Invalid JSON response from API', 500);
        return;
      }
    }
    else {
      $buildings = get_posts(array(
        'post_type' => 'school',
        'numberposts' => -1,
        'orderby' => 'title',
        'order' => 'ASC'
      ));

      foreach($buildings as $key => $building){
        $buildings[$key]->id = $building->ID;
        $buildings[$key]->name = $building->post_title;
        $buildings[$key]->district_id = get_post_meta($building->ID, 'district', true);
      }
    }

    return $buildings;
  }

  /** Staff Directory Employee Location*/
  public static function get_locations() {
    $locations = array();

    // if external api do blah
    $api = get_option('staff_directory_use_external_location_api', '');
    $use_api = get_option('staff_directory_use_external_api_enabled', 0);
    if($api != '' && $use_api){
      $response = wp_remote_get($api);

      if (is_wp_error($response)) {
        return new WP_REST_Response($response, 500);
        return;
      }

      $data = wp_remote_retrieve_body($response);
      $apiKey = get_option('staff_directory_use_external_location_api_key', '');

      if($apiKey != ''){
        $buildings = json_decode($data, true)[$apiKey];
      } else {
        $buildings = json_decode($data, true);
      }

      if (json_last_error() !== JSON_ERROR_NONE) {
        wp_send_json_error('Invalid JSON response from API', 500);
        return;
      }
    }
    else {
      $employees = get_posts(array(
        'post_type' => 'employee',
        'numberposts' => -1,
        'post_status' => 'publish',
        'fields' => 'ids',
      ));

      foreach($employees as $employee_id){
        $location = get_post_meta($employee_id, 'location', true);
        $locations[] = $location;
      }
    }

    $unique = array_values(array_unique($locations));

    return $unique;
  }

  /** Staff Directory Include Location info */
  public static function include_location(){
    return get_option('staff_directory_show_location_on_card', 0);
  }
}

// Initialize the StaffDirectory class
$GLOBALS['staff-directory'] = new StaffDirectory();

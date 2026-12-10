$(document).ready(function() {
  // db_namn, table, db_user, db_shortdriver
  $('#db_namn').change(function(e) {
    if ($('#table').val() !== 'user') {return;}
    //console.log("Leaved");
    var name = $(this).val();
    if (name.indexOf(' ') >= 0) {
      const nameArray = name.split(" ");
      var together = nameArray[0].substring(0, 3) + nameArray[1].substring(0, 3);
      together = together.toLowerCase();
      together = together.replaceAll("Å","a");
      together = together.replaceAll("Ä","a");
      together = together.replaceAll("Ö","o");
      together = together.replaceAll("å","a");
      together = together.replaceAll("ä","a");
      together = together.replaceAll("ö","o");
      var shortdriver = nameArray[0].substring(0, 1) + nameArray[1].substring(0, 1);
      shortdriver = shortdriver.toUpperCase();
    }
    var user = $("#db_user").val();
    if (user == "" && typeof together !== 'undefined') {
      $("#db_user").val(together).change();
    }
    //db_shortdriver
    var driver = $("#db_shortdriver").val();
    if (driver == "" && typeof shortdriver !== 'undefined') {
      $("#db_shortdriver").val(shortdriver).change();
    }


    console.log(user);
    console.log(name,together);
  });

  // Check for duplicates
  $('#db_user').change(function(e) {
    console.log("U HEY");
    // Kolla om id är satt först.
    var id = $("#db_id").val();
    var user = $(this).val();
    var hash = $("hash").val();
    $.get(URLroot + "system/ajax/ajaxRequest.php?action=checkusername&id=" + id + "&user=" + user, function(data, status){
      const obj = JSON.parse(data);
      //console.log($( ".user_icon" ).length);
      if ( $( ".user_icon" ).length == 0 ) {
        $( "#db_user" ).after( '<span class="user_icon" style="padding:10px;"></span>' );
      }
      if (obj.type == 1) { console.log('OK!'); $( ".user_icon" ).html( '<img src="' + URLroot + 'resources/icons/ok.png" width="16" height="16">' );};
      if (obj.type == 0) { console.log('Fail!'); $( ".user_icon" ).html( '<img src="' + URLroot + 'resources/icons/exclamation.png" width="16" height="16">' );};
    });

    console.log("done?");
  });

  // Check for duplicates - checkuserinitials
  $('#db_shortdriver').change(function(e) {
    console.log("S HEY");
    // Kolla om id är satt först.
    var id = $("#db_id").val();
    var initials = $(this).val();
    var hash = $("hash").val();
    $.get(URLroot + "system/ajax/ajaxRequest.php?action=checkuserinitials&id=" + id + "&initials=" + initials, function(data, status){
      const obj = JSON.parse(data);
      //console.log($( ".initials_icon" ).length);
      if ( $( ".initials_icon" ).length == 0 ) {
        $('#db_shortdriver').after( '<span class="initials_icon" style="padding:10px;"></span>' );
      }
      if (obj.type == 1) { console.log('OK!'); $( ".initials_icon" ).html( '<img src="' + URLroot + 'resources/icons/ok.png" width="16" height="16">' );};
      if (obj.type == 0) { console.log('Fail!'); $( ".initials_icon" ).html( '<img src="' + URLroot + 'resources/icons/exclamation.png" width="16" height="16">' );};
    });

    console.log("done?");
  });


});

$(document).ready(function() {
  const picker = document.querySelector('.menumaker-icon-picker');
  const field = document.getElementById('db_menu_icon');
  if (picker && field) {
    const dialog = picker.querySelector('dialog');
    const open = picker.querySelector('[data-open]');
    const search = dialog.querySelector('[data-search]');
    const sort = dialog.querySelector('[data-sort]');
    const grid = dialog.querySelector('[data-grid]');
    const more = dialog.querySelector('[data-more]');
    const empty = dialog.querySelector('[data-empty]');
    const clear = picker.querySelector('[data-clear]');
    const preview = picker.querySelector('[data-preview]');
    const nameLabel = picker.querySelector('[data-name]');
    const icons = new Map();
    const {catalog, keywords, aliases} = JSON.parse(picker.querySelector('script').textContent);
    for (const [directory, names] of Object.entries(catalog)) {
      for (const name of names) {
        if (!icons.has(name)) icons.set(name, directory + name + '.svg');
      }
    }

    const normalize = text => text.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    const words = text => normalize(text).split(/[^a-z0-9]+/).filter(Boolean);
    const translations = new Map(Object.entries(aliases).map(([term, translation]) => [normalize(term), translation]));
    const index = Array.from(icons.keys()).sort().map(name => ({
      name,
      filename: words(name),
      tags: words(Object.hasOwn(keywords, name) ? keywords[name] : '')
    }));
    const pageSize = 60;
    let matches = [];
    let offset = 0;

    function selectIcon(name) {
      field.value = name;
      nameLabel.textContent = name;
      clear.hidden = name === '';
      preview.hidden = !icons.has(name);
      if (preview.hidden) {
        preview.removeAttribute('src');
      } else {
        preview.src = icons.get(name);
      }
    }

    function addResults() {
      const results = document.createDocumentFragment();
      for (const name of matches.slice(offset, offset + pageSize)) {
        const button = document.createElement('button');
        button.type = 'button';
        button.dataset.icon = name;
        const image = document.createElement('img');
        image.src = icons.get(name);
        image.alt = '';
        image.width = 24;
        image.height = 24;
        image.loading = 'lazy';
        button.append(image, document.createTextNode(name));
        results.append(button);
      }
      grid.append(results);
      offset += pageSize;
      more.hidden = offset >= matches.length;
      empty.hidden = matches.length > 0;
    }

    function filterIcons() {
      const terms = words(search.value.trim().replace(/\.svg$/i, ''))
        .map(term => translations.get(term) ?? term);
      const phrase = terms.join('-');
      const results = [];
      for (const {name, filename, tags} of index) {
        let score = 0;
        let matchesAll = true;
        for (const term of terms) {
          if (filename.includes(term)) score += 4;
          else if (filename.some(word => word.startsWith(term))) score += 3;
          else if (tags.includes(term)) score += 2;
          else if (tags.some(word => word.startsWith(term))) score += 1;
          else {
            matchesAll = false;
            break;
          }
        }
        if (matchesAll) {
          if (name === phrase) score += 100;
          else if (terms.length === filename.length && terms.every(term => filename.includes(term))) score += 50;
          else if (phrase && name.startsWith(phrase + '-')) score += 20;
          results.push({name, score});
        }
      }
      if (sort.value === 'relevance') results.sort((a, b) => b.score - a.score);
      if (sort.value === 'desc') results.reverse();
      matches = results.map(result => result.name);
      offset = 0;
      grid.replaceChildren();
      addResults();
    }

    open.addEventListener('click', () => {
      filterIcons();
      dialog.showModal();
    });
    dialog.querySelector('[data-close]').addEventListener('click', () => dialog.close());
    clear.addEventListener('click', () => {
      selectIcon('');
      open.focus();
    });
    search.addEventListener('input', filterIcons);
    sort.addEventListener('change', filterIcons);
    more.addEventListener('click', () => {
      const firstNewResult = grid.children.length;
      addResults();
      grid.children[firstNewResult]?.focus();
    });
    grid.addEventListener('click', event => {
      const button = event.target.closest('button[data-icon]');
      if (button) {
        selectIcon(button.dataset.icon);
        dialog.close();
      }
    });
    selectIcon(field.value);
    picker.hidden = false;
  }

  // Add fields if needed
  // .div_frm_list
  $( "<div id=\"allowed_palette_fields\" class=\"allowed_button_fields\"></div>" ).insertAfter( "p.fld_db_palette" );
  $( "<div id=\"allowed_order_fields\" class=\"allowed_button_fields\"></div>" ).insertAfter( ".div_frm_list" );
  $( "label.fld_db_palette").append('<img class="reload_palette" src="data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIyNCIgaGVpZ2h0PSIyNCIgdmlld0JveD0iMCAwIDI0IDI0Ij48cGF0aCBkPSJNMTIgMGMtNi42MjcgMC0xMiA1LjM3My0xMiAxMnM1LjM3MyAxMiAxMiAxMiAxMi01LjM3MyAxMi0xMi01LjM3My0xMi0xMi0xMnptNSAyMGwtMS4zNTktMi4wMzhjLTEuMDYxLjY1My0yLjMwNSAxLjAzOC0zLjY0MSAxLjAzOC0zLjg1OSAwLTctMy4xNC03LTdoMmMwIDIuNzU3IDIuMjQzIDUgNSA1IC45MjcgMCAxLjc4Ni0uMjY0IDIuNTI3LS43MDhsLTEuNTI3LTIuMjkyaDUuNzE5bC0xLjcxOSA2em0wLThjMC0yLjc1Ny0yLjI0My01LTUtNS0uOTI3IDAtMS43ODYuMjY0LTIuNTI3LjcwOGwxLjUyNyAyLjI5MmgtNS43MTlsMS43MTktNiAxLjM1OSAyLjAzOGMxLjA2MS0uNjUzIDIuMzA1LTEuMDM4IDMuNjQxLTEuMDM4IDMuODU5IDAgNyAzLjE0IDcgN2gtMnoiLz48L3N2Zz4=">');

// $( "<div>xxx</div>" ).insertAfter( "#db_src" );




  $('.reload_palette').on('click',function(){
     getAddToButtons();
  });


  $("#db_label").on('change', function(){
    var pid = $('#db_pid').val() ?? null;
    if (pid == null || pid == 0) return;
    // console.log(pid);
    if (typeof pageLink === 'undefined' || pageLink == null || pid == 0) return;
    pageTmp = JSON.parse(pageLink);
    var pagename = $(this).val();
    pagename = pagename.toLowerCase();
    console.log(pagename);
    pagename = pagename
    .replace(/å/g, 'a')
    .replace(/ä/g, 'a')
    .replace(/ö/g, 'o');
    pagename = pagename.replace(/\s+/g, '_');
    pagename = pagename.replace(/[^a-z0-9_]/g, '');
    pagename = '/'+pageTmp[pid]+'/'+ pagename;
    pagename = pagename.replace(/_+/g, '_'); // Replace multiple underscores with a single one
    // pagename = pagename.replace(/^_/, ''); // Remove leading underscore
    pagename = pagename.replace(/_$/, ''); // Remove trailing underscore
    console.log(pagename);
    $("#db_src").val(pagename);
    // if ()
    // pageLink 
  })


  $('#db_pid').change(function(){
    var id = $(this).find(":selected").val();
    $.ajax({
      url: URLroot + "/system/ajax/ajaxRequest.php?action=menumaker&subaction=path&type=get&data=" + id,
      context: document.body
    }).done(function(data) {
      $('.fld_db_src').val(data).focus();
    });
  });



  $( "#db_table" ).change(function() {
    getAddToButtons();
  });

  function getAddToButtons() {
    var table = $( "#db_table" ).val();
    $.ajax({
      url: URLroot + "/system/ajax/ajaxRequest.php?action=menumaker&subaction=palette&type=get&data=" + table,
      context: document.body
    }).done(function(data) {
      $("#allowed_palette_fields").html(data);
      $("#allowed_order_fields").html(data);
      // Remove .addtopalette from order fields
      $("#allowed_order_fields span").removeClass('addtopalette');
      $("#allowed_order_fields span").addClass('addtoorder');
    });
  }

  // Fixar paletten
  $('body').on('click','.addtopalette',function(){
      var word = $(this).text();
      var textField = $('#db_palette');
      if (textField.val()=='') {
          textField.val(textField.val()+word);
      } else {
          textField.val(textField.val()+','+word);
      }
  });
  // Fixar listningens ordningsföljd
  $('body').on('click','.addtoorder',function(){
      var word = $(this).text();
      var textField = $('.mm_db_list_order');
      if (textField.val()=='') {
          textField.val(textField.val()+word);
      } else {
          textField.val(textField.val()+','+word);
      }
  });

});

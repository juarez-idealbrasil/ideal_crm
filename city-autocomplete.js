(function () {
  var input = document.getElementById('city-input');
  var options = document.getElementById('city-options');
  var stateInput = document.querySelector('input[name="state"]');
  if (!input || !options) return;

  var matches = [];
  var highlighted = -1;
  var requestId = 0;

  function closeOptions() {
    options.classList.remove('open');
    options.innerHTML = '';
    input.setAttribute('aria-expanded', 'false');
    highlighted = -1;
  }

  function selectCity(city, state) {
    input.value = city;
    if (stateInput) stateInput.value = state;
    closeOptions();
  }

  function render() {
    options.innerHTML = '';
    if (!matches.length) {
      closeOptions();
      return;
    }

    matches.forEach(function (item, index) {
      var button = document.createElement('button');
      button.type = 'button';
      button.className = 'city-option';
      button.setAttribute('role', 'option');
      button.innerHTML = item.city + '<span>' + item.state + '</span>';
      button.addEventListener('mousedown', function (event) {
        event.preventDefault();
      });
      button.addEventListener('click', function () {
        selectCity(item.city, item.state);
      });
      options.appendChild(button);
    });

    options.classList.add('open');
    input.setAttribute('aria-expanded', 'true');
  }

  input.addEventListener('input', function () {
    var query = input.value.trim();
    var thisRequest = ++requestId;
    if (query.length < 1) {
      matches = [];
      closeOptions();
      return;
    }

    fetch('cities.php?q=' + encodeURIComponent(query), {
      headers: { 'Accept': 'application/json' }
    })
      .then(function (response) {
        return response.ok ? response.json() : [];
      })
      .then(function (items) {
        if (thisRequest !== requestId) return;
        matches = items;
        highlighted = -1;
        render();
      })
      .catch(function () {
        matches = [];
        closeOptions();
      });
  });

  input.addEventListener('keydown', function (event) {
    var items = options.querySelectorAll('.city-option');
    if (event.key === 'ArrowDown' && items.length) {
      event.preventDefault();
      highlighted = (highlighted + 1) % items.length;
    } else if (event.key === 'ArrowUp' && items.length) {
      event.preventDefault();
      highlighted = (highlighted - 1 + items.length) % items.length;
    } else if (event.key === 'Enter' && highlighted >= 0) {
      event.preventDefault();
      selectCity(matches[highlighted].city, matches[highlighted].state);
      return;
    } else if (event.key === 'Escape') {
      closeOptions();
      return;
    } else {
      return;
    }

    items.forEach(function (item, index) {
      item.classList.toggle('highlighted', index === highlighted);
    });
  });

  input.addEventListener('blur', function () {
    window.setTimeout(closeOptions, 150);
  });
})();

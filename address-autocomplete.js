(function () {
  var zipInput = document.getElementById('zip-code-input');
  var searchButton = document.getElementById('search-cep-button');
  var addressInput = document.getElementById('address-input');
  var numberInput = document.querySelector('input[name="address_number"]');
  var neighborhoodInput = document.getElementById('neighborhood-input');
  var cityInput = document.getElementById('city-input');
  var stateInput = document.querySelector('input[name="state"]');
  var status = document.getElementById('cep-status');
  if (!zipInput || !searchButton) return;

  function digits(value) {
    return String(value).replace(/\D/g, '');
  }

  function formatCep(value) {
    var cep = digits(value).slice(0, 8);
    if (cep.length > 5) {
      return cep.slice(0, 5) + '-' + cep.slice(5);
    }
    return cep;
  }

  function setStatus(message, type) {
    status.textContent = message;
    status.className = 'cep-status' + (type ? ' ' + type : '');
  }

  zipInput.addEventListener('input', function () {
    zipInput.value = formatCep(zipInput.value);
  });

  async function searchCep() {
    var cep = digits(zipInput.value);
    if (cep.length !== 8) {
      setStatus('Informe um CEP valido com 8 digitos.', 'error');
      zipInput.focus();
      return;
    }

    searchButton.disabled = true;
    setStatus('Consultando CEP...');

    try {
      var response = await fetch('https://viacep.com.br/ws/' + cep + '/json/');
      if (!response.ok) throw new Error('Consulta indisponivel');
      var data = await response.json();
      if (data.erro) throw new Error('CEP nao encontrado');

      if (addressInput) addressInput.value = data.logradouro || '';
      if (neighborhoodInput) neighborhoodInput.value = data.bairro || '';
      if (cityInput) cityInput.value = data.localidade || '';
      if (stateInput) stateInput.value = data.uf || '';
      zipInput.value = formatCep(data.cep || cep);
      setStatus('Endereco preenchido automaticamente.', 'success');
      if (numberInput) numberInput.focus();
    } catch (error) {
      setStatus(error.message === 'CEP nao encontrado'
        ? 'CEP nao encontrado.'
        : 'Nao foi possivel consultar o CEP.', 'error');
    } finally {
      searchButton.disabled = false;
    }
  }

  searchButton.addEventListener('click', searchCep);
  zipInput.addEventListener('keydown', function (event) {
    if (event.key === 'Enter') {
      event.preventDefault();
      searchCep();
    }
  });
})();

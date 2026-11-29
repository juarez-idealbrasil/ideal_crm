const pages = {
  dashboard: ["Painel principal", "Visao geral"],
  clients: ["Administracao", "Clientes"],
  access: ["Infraestrutura", "Acessos aos servidores"],
  versions: ["Distribuicao", "Controle de versoes"],
  tickets: ["Atendimento", "Chamados"],
  users: ["Administracao", "Usuarios"]
};

document.querySelectorAll(".nav-item").forEach((button) => {
  button.addEventListener("click", () => navigate(button.dataset.page));
});

document.querySelectorAll("[data-go]").forEach((button) => {
  button.addEventListener("click", () => navigate(button.dataset.go));
});

function navigate(pageName) {
  if (pageName === "clients") {
    window.location.href = "clients.php";
    return;
  }
  const routes = {
    access: "servers.php",
    versions: "versions.php",
    tickets: "tickets.php",
    users: "users.php"
  };
  if (routes[pageName]) {
    window.location.href = routes[pageName];
    return;
  }
  document.querySelectorAll(".nav-item").forEach((item) => item.classList.toggle("active", item.dataset.page === pageName));
  document.querySelectorAll(".page").forEach((page) => page.classList.remove("active"));
  document.getElementById(`${pageName}-page`).classList.add("active");
  document.getElementById("page-kicker").textContent = pages[pageName][0];
  document.getElementById("page-title").textContent = pages[pageName][1];
}

const modal = document.getElementById("client-modal");
document.getElementById("open-client-modal")?.addEventListener("click", () => modal.classList.add("open"));
document.getElementById("close-modal").addEventListener("click", () => modal.classList.remove("open"));
document.getElementById("cancel-modal").addEventListener("click", () => modal.classList.remove("open"));
modal.addEventListener("click", (event) => {
  if (event.target === modal) modal.classList.remove("open");
});

document.querySelector(".sidebar-footer .icon-button").addEventListener("click", () => {
  window.location.href = "logout.php";
});

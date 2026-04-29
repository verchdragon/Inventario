
document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll(".sucursal-link").forEach(link => {
        link.addEventListener("click", function () {
            const id = this.dataset.id;

            fetch("get_sucursal.php", {
                method: "POST",
                headers: {
                    "Content-Type": "application/x-www-form-urlencoded"
                },
                body: "id=" + encodeURIComponent(id)
            })
            .then(response => response.json())
            .then(sucursal => {
                document.getElementById("modalNombreSucursal").innerText = sucursal.nombre;
                document.getElementById("modalGerente").innerText = sucursal.gerente || "-";
                document.getElementById("modalSubgerente").innerText = sucursal.subgerente || "-";
                document.getElementById("modalTelefono").innerHTML = sucursal.telefono 
                    ? `<a href="https://wa.me/52${sucursal.telefono}" target="_blank">${sucursal.telefono}</a>` 
                    : "-";
                document.getElementById("modalCorreo").innerText = sucursal.correo || "-";
                document.getElementById("modalFacebook").innerText = sucursal.facebook || "-";
                document.getElementById("modalDireccion").innerText = sucursal.direccion || "-";
                document.getElementById("modalAnydeskPrincipal").innerText = sucursal.anydesk_principal || "-";
                document.getElementById("modalAnydeskSecundario").innerText = sucursal.anydesk_secundario || "-";
            })
            .catch(() => {
                alert("Error al obtener la información de la sucursal.");
            });
        });
    });
});

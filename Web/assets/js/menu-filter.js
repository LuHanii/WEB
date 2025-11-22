document.addEventListener("DOMContentLoaded", () => {
    const filters = document.querySelectorAll("#menuFilters button");
    const rows = document.querySelectorAll("#menuTable tbody tr");

    filters.forEach((button) => {
        button.addEventListener("click", () => {
            filters.forEach((btn) => btn.classList.remove("active"));
            button.classList.add("active");

            const category = button.dataset.category;
            rows.forEach((row) => {
                if (category === "all") {
                    row.style.display = "";
                } else {
                    row.style.display = row.dataset.category === category ? "" : "none";
                }
            });
        });
    });
});


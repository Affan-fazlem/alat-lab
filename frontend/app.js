const API = window.APP_CONFIG.API_BASE_URL.replace(/\/$/, "");

const state = {
  ruangan: [],
  barang: [],
  peminjaman: []
};

const $ = (selector) => document.querySelector(selector);

function escapeHtml(value) {
  return String(value ?? "")
    .replaceAll("&", "&amp;")
    .replaceAll("<", "&lt;")
    .replaceAll(">", "&gt;")
    .replaceAll('"', "&quot;")
    .replaceAll("'", "&#039;");
}

function statusClass(status) {
  return String(status).toLowerCase().replaceAll(" ", "-");
}

function showToast(message, isError = false) {
  const toast = $("#toast");
  toast.textContent = message;
  toast.classList.toggle("error", isError);
  toast.classList.add("show");

  clearTimeout(showToast.timer);
  showToast.timer = setTimeout(() => toast.classList.remove("show"), 2500);
}

async function request(endpoint, options = {}) {
  const response = await fetch(`${API}/${endpoint}`, {
    headers: { "Content-Type": "application/json", ...(options.headers || {}) },
    ...options
  });

  let payload;
  try {
    payload = await response.json();
  } catch {
    throw new Error("Respons server bukan JSON yang valid.");
  }

  if (!response.ok || payload.success === false) {
    throw new Error(payload.message || "Permintaan gagal.");
  }

  return payload;
}

async function checkConnection() {
  const element = $("#connectionStatus");

  try {
    await request("health.php");
    element.textContent = "Database terhubung";
    element.className = "connection online";
  } catch (error) {
    element.textContent = "Server tidak terhubung";
    element.className = "connection offline";
  }
}

async function loadDashboard() {
  const payload = await request("dashboard.php");
  const { summary, latest } = payload.data;

  $("#summaryRuangan").textContent = summary.jumlah_ruangan;
  $("#summaryBarang").textContent = summary.jenis_barang;
  $("#summaryTersedia").textContent = summary.stok_tersedia;
  $("#summaryDipinjam").textContent = summary.sedang_dipinjam;

  $("#dashboardPeminjamanBody").innerHTML = latest.length
    ? latest.map(item => `
      <tr>
        <td>${escapeHtml(item.id_peminjaman)}</td>
        <td>${escapeHtml(item.nama_peminjam)}</td>
        <td>${escapeHtml(item.nim)}</td>
        <td>${escapeHtml(item.nama_barang)}</td>
        <td>${escapeHtml(item.jumlah_pinjam)}</td>
        <td><span class="status ${statusClass(item.status_peminjaman)}">${escapeHtml(item.status_peminjaman)}</span></td>
      </tr>
    `).join("")
    : '<tr><td colspan="6" class="empty">Belum ada data peminjaman.</td></tr>';
}

async function loadRuangan(search = "") {
  const payload = await request(`ruangan.php?search=${encodeURIComponent(search)}`);
  state.ruangan = payload.data;
  renderRuangan();
  renderRuanganOptions();
}

function renderRuangan() {
  $("#ruanganBody").innerHTML = state.ruangan.length
    ? state.ruangan.map(item => `
      <tr>
        <td>${escapeHtml(item.id_ruangan)}</td>
        <td>${escapeHtml(item.nama_ruangan)}</td>
        <td>${escapeHtml(item.lokasi || "-")}</td>
        <td>
          <div class="actions">
            <button class="btn small edit" onclick="editRuangan(${item.id_ruangan})">Edit</button>
            <button class="btn small delete" onclick="deleteRuangan(${item.id_ruangan})">Hapus</button>
          </div>
        </td>
      </tr>
    `).join("")
    : '<tr><td colspan="4" class="empty">Data ruangan tidak ditemukan.</td></tr>';
}

function renderRuanganOptions() {
  $("#barang_id_ruangan").innerHTML =
    '<option value="">Pilih ruangan</option>' +
    state.ruangan.map(item =>
      `<option value="${item.id_ruangan}">${escapeHtml(item.nama_ruangan)}</option>`
    ).join("");
}

async function loadBarang(search = "") {
  const payload = await request(`barang.php?search=${encodeURIComponent(search)}`);
  state.barang = payload.data;
  renderBarang();
  renderBarangOptions();
}

function renderBarang() {
  $("#barangBody").innerHTML = state.barang.length
    ? state.barang.map(item => `
      <tr>
        <td>${escapeHtml(item.id_barang)}</td>
        <td>${escapeHtml(item.kode_barang)}</td>
        <td>${escapeHtml(item.nama_barang)}</td>
        <td>${escapeHtml(item.nama_ruangan)}</td>
        <td>${escapeHtml(item.jumlah_total)}</td>
        <td>${escapeHtml(item.jumlah_tersedia)}</td>
        <td>${escapeHtml(item.kondisi)}</td>
        <td><span class="status ${statusClass(item.status)}">${escapeHtml(item.status)}</span></td>
        <td>
          <div class="actions">
            <button class="btn small edit" onclick="editBarang(${item.id_barang})">Edit</button>
            <button class="btn small delete" onclick="deleteBarang(${item.id_barang})">Hapus</button>
          </div>
        </td>
      </tr>
    `).join("")
    : '<tr><td colspan="9" class="empty">Data barang tidak ditemukan.</td></tr>';
}

function renderBarangOptions() {
  $("#peminjaman_id_barang").innerHTML =
    '<option value="">Pilih barang</option>' +
    state.barang.map(item =>
      `<option value="${item.id_barang}">${escapeHtml(item.kode_barang)} - ${escapeHtml(item.nama_barang)} (tersedia: ${item.jumlah_tersedia})</option>`
    ).join("");
}

async function loadPeminjaman(search = "") {
  const payload = await request(`peminjaman.php?search=${encodeURIComponent(search)}`);
  state.peminjaman = payload.data;
  renderPeminjaman();
}

function renderPeminjaman() {
  $("#peminjamanBody").innerHTML = state.peminjaman.length
    ? state.peminjaman.map(item => `
      <tr>
        <td>${escapeHtml(item.id_peminjaman)}</td>
        <td>${escapeHtml(item.nama_barang)}</td>
        <td>${escapeHtml(item.nama_peminjam)}</td>
        <td>${escapeHtml(item.nim)}</td>
        <td>${escapeHtml(item.tanggal_pinjam)}</td>
        <td>${escapeHtml(item.tanggal_kembali || "-")}</td>
        <td>${escapeHtml(item.jumlah_pinjam)}</td>
        <td><span class="status ${statusClass(item.status_peminjaman)}">${escapeHtml(item.status_peminjaman)}</span></td>
        <td>${escapeHtml(item.keterangan || "-")}</td>
        <td>
          <div class="actions">
            <button class="btn small edit" onclick="editPeminjaman(${item.id_peminjaman})">Edit</button>
            <button class="btn small delete" onclick="deletePeminjaman(${item.id_peminjaman})">Hapus</button>
          </div>
        </td>
      </tr>
    `).join("")
    : '<tr><td colspan="10" class="empty">Data peminjaman tidak ditemukan.</td></tr>';
}

async function reloadAll() {
  try {
    await Promise.all([
      loadRuangan($("#searchRuangan").value),
      loadBarang($("#searchBarang").value),
      loadPeminjaman($("#searchPeminjaman").value),
      loadDashboard()
    ]);
  } catch (error) {
    showToast(error.message, true);
  }
}

function openForm(id) {
  document.getElementById(id).classList.remove("hidden");
}

function closeForm(id) {
  document.getElementById(id).classList.add("hidden");
}

function resetRuanganForm() {
  $("#ruanganForm").reset();
  $("#ruanganId").value = "";
}

function resetBarangForm() {
  $("#barangForm").reset();
  $("#barangId").value = "";
}

function resetPeminjamanForm() {
  $("#peminjamanForm").reset();
  $("#peminjamanId").value = "";
  $("#tanggal_pinjam").value = new Date().toISOString().slice(0, 10);
}

document.querySelectorAll(".nav-btn").forEach(button => {
  button.addEventListener("click", () => {
    document.querySelectorAll(".nav-btn").forEach(item => item.classList.remove("active"));
    document.querySelectorAll(".page").forEach(item => item.classList.remove("active"));

    button.classList.add("active");
    document.getElementById(button.dataset.page).classList.add("active");
  });
});

document.querySelectorAll("[data-open-form]").forEach(button => {
  button.addEventListener("click", () => {
    const id = button.dataset.openForm;
    if (id === "ruanganFormPanel") resetRuanganForm();
    if (id === "barangFormPanel") resetBarangForm();
    if (id === "peminjamanFormPanel") resetPeminjamanForm();
    openForm(id);
  });
});

document.querySelectorAll("[data-close-form]").forEach(button => {
  button.addEventListener("click", () => closeForm(button.dataset.closeForm));
});

$("#ruanganForm").addEventListener("submit", async event => {
  event.preventDefault();

  const id = $("#ruanganId").value;
  const payload = {
    nama_ruangan: $("#nama_ruangan").value.trim(),
    lokasi: $("#lokasi").value.trim()
  };

  try {
    await request(id ? `ruangan.php?id=${id}` : "ruangan.php", {
      method: id ? "PUT" : "POST",
      body: JSON.stringify(payload)
    });
    closeForm("ruanganFormPanel");
    resetRuanganForm();
    showToast("Data ruangan berhasil disimpan.");
    await reloadAll();
  } catch (error) {
    showToast(error.message, true);
  }
});

$("#barangForm").addEventListener("submit", async event => {
  event.preventDefault();

  const id = $("#barangId").value;
  const payload = {
    nama_barang: $("#nama_barang").value.trim(),
    kode_barang: $("#kode_barang").value.trim(),
    id_ruangan: Number($("#barang_id_ruangan").value),
    jumlah_total: Number($("#jumlah_total").value),
    jumlah_tersedia: Number($("#jumlah_tersedia").value),
    kondisi: $("#kondisi").value,
    status: $("#status").value
  };

  try {
    await request(id ? `barang.php?id=${id}` : "barang.php", {
      method: id ? "PUT" : "POST",
      body: JSON.stringify(payload)
    });
    closeForm("barangFormPanel");
    resetBarangForm();
    showToast("Data barang berhasil disimpan.");
    await reloadAll();
  } catch (error) {
    showToast(error.message, true);
  }
});

$("#peminjamanForm").addEventListener("submit", async event => {
  event.preventDefault();

  const id = $("#peminjamanId").value;
  const payload = {
    id_barang: Number($("#peminjaman_id_barang").value),
    nama_peminjam: $("#nama_peminjam").value.trim(),
    nim: $("#nim").value.trim(),
    tanggal_pinjam: $("#tanggal_pinjam").value,
    tanggal_kembali: $("#tanggal_kembali").value,
    jumlah_pinjam: Number($("#jumlah_pinjam").value),
    status_peminjaman: $("#status_peminjaman").value,
    keterangan: $("#keterangan").value.trim()
  };

  try {
    await request(id ? `peminjaman.php?id=${id}` : "peminjaman.php", {
      method: id ? "PUT" : "POST",
      body: JSON.stringify(payload)
    });
    closeForm("peminjamanFormPanel");
    resetPeminjamanForm();
    showToast("Data peminjaman berhasil disimpan.");
    await reloadAll();
  } catch (error) {
    showToast(error.message, true);
  }
});

window.editRuangan = async id => {
  try {
    const { data } = await request(`ruangan.php?id=${id}`);
    $("#ruanganId").value = data.id_ruangan;
    $("#nama_ruangan").value = data.nama_ruangan;
    $("#lokasi").value = data.lokasi || "";
    openForm("ruanganFormPanel");
    window.scrollTo({ top: 0, behavior: "smooth" });
  } catch (error) {
    showToast(error.message, true);
  }
};

window.deleteRuangan = async id => {
  if (!confirm("Hapus data ruangan ini?")) return;

  try {
    await request(`ruangan.php?id=${id}`, { method: "DELETE" });
    showToast("Data ruangan berhasil dihapus.");
    await reloadAll();
  } catch (error) {
    showToast(error.message, true);
  }
};

window.editBarang = async id => {
  try {
    const { data } = await request(`barang.php?id=${id}`);
    $("#barangId").value = data.id_barang;
    $("#nama_barang").value = data.nama_barang;
    $("#kode_barang").value = data.kode_barang;
    $("#barang_id_ruangan").value = data.id_ruangan;
    $("#jumlah_total").value = data.jumlah_total;
    $("#jumlah_tersedia").value = data.jumlah_tersedia;
    $("#kondisi").value = data.kondisi;
    $("#status").value = data.status;
    openForm("barangFormPanel");
    window.scrollTo({ top: 0, behavior: "smooth" });
  } catch (error) {
    showToast(error.message, true);
  }
};

window.deleteBarang = async id => {
  if (!confirm("Hapus data barang ini?")) return;

  try {
    await request(`barang.php?id=${id}`, { method: "DELETE" });
    showToast("Data barang berhasil dihapus.");
    await reloadAll();
  } catch (error) {
    showToast(error.message, true);
  }
};

window.editPeminjaman = async id => {
  try {
    const { data } = await request(`peminjaman.php?id=${id}`);
    $("#peminjamanId").value = data.id_peminjaman;
    $("#peminjaman_id_barang").value = data.id_barang;
    $("#nama_peminjam").value = data.nama_peminjam;
    $("#nim").value = data.nim;
    $("#tanggal_pinjam").value = data.tanggal_pinjam;
    $("#tanggal_kembali").value = data.tanggal_kembali || "";
    $("#jumlah_pinjam").value = data.jumlah_pinjam;
    $("#status_peminjaman").value = data.status_peminjaman;
    $("#keterangan").value = data.keterangan || "";
    openForm("peminjamanFormPanel");
    window.scrollTo({ top: 0, behavior: "smooth" });
  } catch (error) {
    showToast(error.message, true);
  }
};

window.deletePeminjaman = async id => {
  if (!confirm("Hapus data peminjaman ini? Stok aktif akan dikembalikan.")) return;

  try {
    await request(`peminjaman.php?id=${id}`, { method: "DELETE" });
    showToast("Data peminjaman berhasil dihapus.");
    await reloadAll();
  } catch (error) {
    showToast(error.message, true);
  }
};

let searchTimer;
function debounceSearch(callback) {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(callback, 250);
}

$("#searchRuangan").addEventListener("input", () => debounceSearch(async () => {
  try { await loadRuangan($("#searchRuangan").value); }
  catch (error) { showToast(error.message, true); }
}));

$("#searchBarang").addEventListener("input", () => debounceSearch(async () => {
  try { await loadBarang($("#searchBarang").value); }
  catch (error) { showToast(error.message, true); }
}));

$("#searchPeminjaman").addEventListener("input", () => debounceSearch(async () => {
  try { await loadPeminjaman($("#searchPeminjaman").value); }
  catch (error) { showToast(error.message, true); }
}));

$("#refreshDashboard").addEventListener("click", async () => {
  try {
    await loadDashboard();
    showToast("Dashboard diperbarui.");
  } catch (error) {
    showToast(error.message, true);
  }
});

(async function init() {
  await checkConnection();
  await reloadAll();
})();

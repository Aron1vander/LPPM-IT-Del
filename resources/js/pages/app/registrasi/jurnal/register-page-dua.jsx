import AppLayout from "@/layouts/app-layout";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Checkbox } from "@/components/ui/checkbox";
import { Button } from "@/components/ui/button";
import { router } from "@inertiajs/react";
import { useState } from "react";
import { route } from "ziggy-js";

export default function RegisterPageDua({ journal }) {
    const [judulMakalah, setJudulMakalah] = useState("");
    const [namaJurnal, setNamaJurnal] = useState("");
    const [website, setWebsite] = useState("");
    const [tanggalMulai, setTanggalMulai] = useState("");
    const [tanggalSelesai, setTanggalSelesai] = useState("");
    const [mesinPengindex, setMesinPengindex] = useState("");
    const [biayaPublikasi, setBiayaPublikasi] = useState("");

    const [kategori, setKategori] = useState("");
    const [sintaDipilih, setSintaDipilih] = useState("");
    const [sjrDipilih, setSjrDipilih] = useState("");

    const [errors, setErrors] = useState({});
    const [biayaError, setBiayaError] = useState("");

    /* ================= STEP ================= */
    const steps = [
        "Submit Data",
        "Submit Paper",
        "Review",
        "Submit Artefak",
        "Konfirmasi Kaprodi",
        "Konfirmasi LPPM",
        "Pencairan Dana",
        "Berhasil",
    ];
    const activeStep = -1;

    /* ================= BATAS BIAYA ================= */
    const getMaxBiaya = () => {
        if (kategori === "Jurnal Nasional") {
            return { max: 500000, note: "⚠️ Hanya untuk dosen tanpa Jabatan Fungsional" };
        }
        if (kategori === "Jurnal Nasional Terakreditasi") {
            if (["S1", "S2"].includes(sintaDipilih)) return { max: 2500000 };
            if (["S3", "S4"].includes(sintaDipilih)) return { max: 1000000 };
            if (["S5", "S6"].includes(sintaDipilih)) return { max: 750000 };
        }
        if (kategori === "Jurnal Internasional Terakreditasi") {
            return { max: 8000000 };
        }
        if (kategori === "Jurnal Internasional (SJR)") {
            if (sjrDipilih === "Q1") return { max: 20000000 };
            if (sjrDipilih === "Q2") return { max: 15000000 };
            if (sjrDipilih === "Q3") return { max: 10000000 };
            if (sjrDipilih === "Q4") return { max: 9000000 };
        }
        return null;
    };

    const maxBiaya = getMaxBiaya()?.max ?? Infinity;

    /* ================= SUBMIT ================= */
    const handleSubmit = () => {
        const e = {};
        if (!judulMakalah) e.judulMakalah = "Wajib diisi";
        if (!namaJurnal) e.namaJurnal = "Wajib diisi";
        if (!website) e.website = "Wajib diisi";
        if (!tanggalMulai) e.tanggalMulai = "Wajib diisi";
        if (!tanggalSelesai) e.tanggalSelesai = "Wajib diisi";
        if (!mesinPengindex) e.mesinPengindex = "Wajib diisi";
        if (!kategori) e.kategori = "Pilih kategori jurnal";
        if (!biayaPublikasi) e.biayaPublikasi = "Wajib diisi";
        if (biayaPublikasi > maxBiaya) e.biayaPublikasi = "Melebihi batas";

        setErrors(e);
        if (Object.keys(e).length) return;

        router.post(route("registrasi.jurnal.step2.store", { journal: journal.id }), {
            judul_makalah: judulMakalah,
            nama_jurnal: namaJurnal,
            website,
            tanggal_mulai: tanggalMulai,
            tanggal_selesai: tanggalSelesai,
            mesin_pengindex: mesinPengindex,
            biaya_publikasi: biayaPublikasi,
            kategori_kewajiban: [
                kategori,
                sintaDipilih && `SINTA ${sintaDipilih}`,
                sjrDipilih && `SJR ${sjrDipilih}`,
            ].filter(Boolean),
        });
    };

    return (
        <AppLayout>
            <div className="max-w-4xl mx-auto px-6 py-10 space-y-10">

                {/* ================= PROGRESS ================= */}
                <div className="flex justify-between items-center">
                    {steps.map((label, i) => {
                        const active = i <= activeStep;
                        return (
                            <div key={i} className="flex-1 relative flex flex-col items-center">
                                <div className={`h-7 w-7 rounded-full text-xs flex items-center justify-center
                                    ${active ? "bg-black text-white" : "bg-gray-200 text-gray-500"}`}>
                                    {i + 1}
                                </div>
                                {i < steps.length - 1 && (
                                    <div className={`absolute top-[14px] left-1/2 w-full h-[3px]
                                        ${active ? "bg-black" : "bg-gray-300"}`} />
                                )}
                                <p className="text-[10px] mt-2 text-center">{label}</p>
                            </div>
                        );
                    })}
                </div>

                <h1 className="text-2xl font-semibold text-center">
                    Pengajuan Dana Registrasi Jurnal
                </h1>

                {/* ================= FORM CARD ================= */}
                
                    <Field label="Judul Makalah" value={judulMakalah} set={setJudulMakalah} err={errors.judulMakalah} />
                    <Field label="Nama Jurnal" value={namaJurnal} set={setNamaJurnal} err={errors.namaJurnal} />
                    <Field label="Website" value={website} set={setWebsite} err={errors.website} />

                    {/* WAKTU */}
                    <div>
                        <Label>Waktu Pelaksanaan</Label>
                        <div className="grid grid-cols-2 gap-3">
                            <Input id="tanggal-mulai" type="date" value={tanggalMulai} onChange={e => setTanggalMulai(e.target.value)} />
                            <Input id="tanggal-selesai" btype="date" value={tanggalSelesai} onChange={e => setTanggalSelesai(e.target.value)} />
                        </div>
                    </div>

                    <Field label="Mesin Pengindex" value={mesinPengindex} set={setMesinPengindex} err={errors.mesinPengindex} />

                    {/* KATEGORI */}
                    <div>
                        <Label>Kategori Jurnal</Label>
                        <div className="grid grid-cols-2 gap-2 mt-2">
                            {[
                                "Jurnal Nasional",
                                "Jurnal Nasional Terakreditasi",
                                "Jurnal Internasional Terakreditasi",
                                "Jurnal Internasional (SJR)",
                            ].map(item => (
                                <label key={item} className="flex gap-2 items-center text-sm">
                                    <Checkbox checked={kategori === item}
                                        onCheckedChange={() => {
                                            setKategori(item);
                                            setSintaDipilih("");
                                            setSjrDipilih("");
                                            setBiayaPublikasi("");
                                        }} />
                                    {item}
                                </label>
                            ))}
                        </div>
                    </div>

                    {/* SINTA */}
                    {kategori === "Jurnal Nasional Terakreditasi" && (
                        <div className="ml-4">
                            <Label className="text-sm">Pilih SINTA</Label>
                            <div className="grid grid-cols-3 gap-2 mt-2">
                                {["S1", "S2", "S3", "S4", "S5", "S6"].map(s => (
                                    <label key={s} className="flex items-center gap-2 text-sm">
                                        <Checkbox checked={sintaDipilih === s} onCheckedChange={() => setSintaDipilih(s)} />
                                        {s}
                                    </label>
                                ))}
                            </div>
                        </div>
                    )}

                    {/* SJR */}
                    {kategori === "Jurnal Internasional (SJR)" && (
                        <div className="ml-4">
                            <Label className="text-sm">Pilih SJR</Label>
                            <div className="grid grid-cols-2 gap-2 mt-2">
                                {["Q1", "Q2", "Q3", "Q4"].map(q => (
                                    <label key={q} className="flex items-center gap-2 text-sm">
                                        <Checkbox checked={sjrDipilih === q} onCheckedChange={() => setSjrDipilih(q)} />
                                        SJR {q}
                                    </label>
                                ))}
                            </div>
                        </div>
                    )}

                    {/* BIAYA */}
                    <div>
                        <Label>Biaya Publikasi (Rp)</Label>
                        <Input
                            type="number"
                            value={biayaPublikasi}
                            onChange={e => {
                                const val = Number(e.target.value);
                                if (val > maxBiaya) {
                                    setBiayaPublikasi(maxBiaya);
                                    setBiayaError(`Maksimal Rp ${maxBiaya.toLocaleString("id-ID")}`);
                                } else {
                                    setBiayaPublikasi(val);
                                    setBiayaError("");
                                }
                            }}
                        />
                        {getMaxBiaya() && (
                            <p className="text-xs text-blue-700 mt-1">
                                Maksimal: Rp {maxBiaya.toLocaleString("id-ID")}
                            </p>
                        )}
                        {biayaError && <p className="text-xs text-red-600 mt-1">⚠️ {biayaError}</p>}
                    </div>

                    <div className="flex justify-end pt-4">
                        <Button onClick={handleSubmit}>Submit</Button>
                    </div>

                </div>
            
        </AppLayout>
    );
}

/* ================= FIELD ================= */
function Field({ label, value, set, err }) {
    return (
        <div>
            <Label>{label}</Label>
            <Input value={value} onChange={e => set(e.target.value)} />
            {err && <p className="text-xs text-red-500">{err}</p>}
        </div>
    );
}

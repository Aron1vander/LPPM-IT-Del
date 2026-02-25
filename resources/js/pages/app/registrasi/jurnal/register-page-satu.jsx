import { useState } from "react";
import { router } from "@inertiajs/react";
import { route } from "ziggy-js";

import AppLayout from "@/layouts/app-layout";

import { Label } from "@/components/ui/label";
import { Input } from "@/components/ui/input";
import { Checkbox } from "@/components/ui/checkbox";
import { Button } from "@/components/ui/button";
import { Plus } from "lucide-react";

export default function RegisterPageSatu() {
    const [tipePenulis, setTipePenulis] = useState("");
    const [ketidaklengkapan, setKetidaklengkapan] = useState("");

    const [melakukanPenelitian, setMelakukanPenelitian] = useState(true);
    const [sudahMengabdi, setSudahMengabdi] = useState(false);

    const [authors, setAuthors] = useState([
        { name: "", nidn: "" },
        { name: "", nidn: "" },
    ]);

    const [errors, setErrors] = useState({});

    const addAuthor = () =>
        setAuthors([...authors, { name: "", nidn: "" }]);

    const updateAuthor = (index, field, value) => {
        const updated = [...authors];
        updated[index][field] = value;
        setAuthors(updated);

        setErrors((prev) => ({
            ...prev,
            [`author_${field}_${index}`]: null,
        }));
    };

    const handleSubmit = () => {
        const newErrors = {};

        if (!tipePenulis.trim()) {
            newErrors.tipePenulis = "Tipe penulis tidak boleh kosong";
        }

        authors.forEach((author, index) => {
            if (!author.name.trim()) {
                newErrors[`author_name_${index}`] =
                    `Nama penulis ${index + 1} tidak boleh kosong`;
            }
            if (!author.nidn.trim()) {
                newErrors[`author_nidn_${index}`] =
                    `NIDN penulis ${index + 1} tidak boleh kosong`;
            }
        });

        setErrors(newErrors);
        if (Object.keys(newErrors).length > 0) return;

        router.post(route("registrasi.jurnal.step1.store"), {
            tipe_penulis: tipePenulis,
            ketidaklengkapan,
            melakukan_penelitian_internal: melakukanPenelitian,
            sudah_mengabdi: sudahMengabdi,
            authors,
        });
    };

    return (
        <AppLayout>
            <div className="max-w-4xl mx-auto px-6 py-10 space-y-8">

                <h1 className="text-2xl font-semibold text-center">
                    Registrasi Pengajuan Dana
                </h1>

                {/* ================= FORM CARD ================= */}
                    {/* TIPE PENULIS */}
                    <div>
                        <Label className="text-sm">Tipe Penulis</Label>
                        <Input
                            className="h-9 text-sm mt-1"
                            placeholder="Masukkan tipe penulis"
                            value={tipePenulis}
                            onChange={(e) => {
                                setTipePenulis(e.target.value);
                                setErrors((prev) => ({
                                    ...prev,
                                    tipePenulis: null,
                                }));
                            }}
                        />
                        {errors.tipePenulis && (
                            <p className="text-xs text-red-500 mt-1">
                                {errors.tipePenulis}
                            </p>
                        )}
                    </div>

                    {/* DAFTAR PENULIS */}
                    <div>
                        <Label className="text-sm mb-3 block">
                            Daftar Penulis
                        </Label>

                        <div className="space-y-6">
                            {authors.map((author, index) => (
                                <div key={index} className="grid grid-cols-2 gap-4">

                                    <div>
                                        <Label className="text-xs">
                                            Nama Penulis {index + 1}
                                        </Label>
                                        <Input
                                            id={`penulis-${index}`}
                                            className="h-9 text-sm mt-1"
                                            placeholder="Nama penulis"
                                            value={author.name}
                                            onChange={(e) =>
                                                updateAuthor(index, "name", e.target.value)
                                            }
                                        />
                                        {errors[`author_name_${index}`] && (
                                            <p className="text-xs text-red-500 mt-1">
                                                {errors[`author_name_${index}`]}
                                            </p>
                                        )}
                                    </div>

                                    <div>
                                        <Label className="text-xs">
                                            NIDN Penulis {index + 1}
                                        </Label>
                                        <Input
                                            id={`NIDN-${index}`}
                                            className="h-9 text-sm mt-1"
                                            placeholder="Masukkan NIDN"
                                            value={author.nidn}
                                            onChange={(e) =>
                                                updateAuthor(index, "nidn", e.target.value)
                                            }
                                        />
                                        {errors[`author_nidn_${index}`] && (
                                            <p className="text-xs text-red-500 mt-1">
                                                {errors[`author_nidn_${index}`]}
                                            </p>
                                        )}
                                    </div>

                                </div>
                            ))}
                        </div>

                        <div className="flex justify-end mt-4">
                            <Button
                                variant="outline"
                                size="sm"
                                className="flex items-center gap-2 text-xs"
                                onClick={addAuthor}
                            >
                                <Plus className="h-3 w-3" />
                                Tambah Penulis
                            </Button>
                        </div>
                    </div>

                    {/* KEWAJIBAN */}
                    <div>
                        <Label className="text-sm mb-3 block">
                            Kewajiban Penelitian
                        </Label>

                        <div className="space-y-2">
                            <label className="flex items-center gap-2 text-sm">
                                <Checkbox
                                    checked={melakukanPenelitian}
                                    onCheckedChange={setMelakukanPenelitian}
                                />
                                Sudah melakukan penelitian internal
                            </label>

                            <label className="flex items-center gap-2 text-sm">
                                <Checkbox
                                    checked={sudahMengabdi}
                                    onCheckedChange={setSudahMengabdi}
                                />
                                Sudah mengabdi
                            </label>
                        </div>
                    </div>

                    {/* KETIDAKLENGKAPAN */}
                    <div>
                        <Label className="text-sm">Ketidaklengkapan</Label>
                        <Input
                            className="h-9 text-sm mt-1"
                            placeholder="Isi jika ada ketidaklengkapan"
                            value={ketidaklengkapan}
                            onChange={(e) => setKetidaklengkapan(e.target.value)}
                        />
                    </div>

                    {/* SUBMIT */}
                    <div className="flex justify-end pt-4">
                        <Button onClick={handleSubmit}>
                            Submit
                        </Button>
                    </div>

            </div>
        </AppLayout>
    );
}

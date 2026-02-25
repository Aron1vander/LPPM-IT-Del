import AppLayout from "@/layouts/app-layout";
import { useForm } from "@inertiajs/react";
import { Button } from "@/components/ui/button";

export default function ProfilePage({ user, profile, isDosen }) {
    const { data, setData, post, processing, errors } = useForm({
        nama: profile?.nama || user.name || "",
        prodi: profile?.prodi || "",
        nidn: profile?.nidn || "",
        no_hp: profile?.no_hp || "",
        gelar: profile?.gelar || "",
        scopus_id: profile?.scopus_id || "",
        sinta_id: profile?.sinta_id || "",
        foto: null,
    });

    const submit = (e) => {
        e.preventDefault();

        post(route("profile.update"), {
            forceFormData: true, // 🔴 WAJIB untuk upload file
            preserveScroll: true,
        });
    };

    return (
        <AppLayout>
            <div className="max-w-3xl mx-auto py-10">
                <h1 className="text-3xl font-semibold mb-8">Profil</h1>

                <div className="rounded-xl p-6 bg-blue-50 border border-blue-200">

                    {/* FOTO PROFIL */}
                    <div className="flex items-center gap-4 mb-6">
                        <img
                            src={
                                profile?.foto
                                    ? `/storage/${profile.foto}`
                                    : "/img/default-user.png"
                            }
                            className="w-20 h-20 rounded-full object-cover border"
                        />

                        <input
                            type="file"
                            accept="image/*"
                            onChange={(e) => setData("foto", e.target.files[0])}
                        />
                    </div>

                    <form onSubmit={submit} className="space-y-4">
                        {/* NAMA */}
                        <Field
                            label="Nama"
                            value={data.nama}
                            error={errors.nama}
                            onChange={(e) => setData("nama", e.target.value)}
                        />

                        {/* PRODI */}
                        <Field
                            label="Program Studi"
                            value={data.prodi}
                            error={errors.prodi}
                            onChange={(e) => setData("prodi", e.target.value)}
                        />

                        {/* NIDN */}
                        <Field
                            label="NIDN"
                            value={data.nidn}
                            error={errors.nidn}
                            onChange={(e) => setData("nidn", e.target.value)}
                        />

                        {/* NO HP */}
                        <Field
                            label="No HP"
                            value={data.no_hp}
                            error={errors.no_hp}
                            onChange={(e) => setData("no_hp", e.target.value)}
                        />

                        {/* GELAR */}
                        <Field
                            label="Gelar"
                            value={data.gelar}
                            error={errors.gelar}
                            onChange={(e) => setData("gelar", e.target.value)}
                        />

                        {isDosen && (
                            <>
                                <Field
                                    label="Scopus ID"
                                    value={data.scopus_id}
                                    onChange={(e) => setData("scopus_id", e.target.value)}
                                />
                                <Field
                                    label="SINTA ID"
                                    value={data.sinta_id}
                                    onChange={(e) => setData("sinta_id", e.target.value)}
                                />
                            </>
                        )}

                        <Button
                            disabled={processing}
                            className="px-6 py-2 bg-black text-white"
                        >
                            {processing ? "Menyimpan..." : "Simpan Perubahan"}
                        </Button>
                    </form>
                </div>
            </div>
        </AppLayout>
    );
}

/**
 * Reusable Input Field
 */
function Field({ label, value, onChange, error }) {
    return (
        <div>
            <label className="font-medium">{label}</label>
            <input
                className={`w-full px-3 py-2 border rounded-lg ${
                    error ? "border-red-500" : ""
                }`}
                value={value}
                onChange={onChange}
            />
            {error && (
                <p className="text-sm text-red-500 mt-1">{error}</p>
            )}
        </div>
    );
}

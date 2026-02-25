import AppLayout from "@/layouts/app-layout";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Button } from "@/components/ui/button";
import { Plus } from "lucide-react";
import { useState } from "react";
import { router } from "@inertiajs/react";
import { route } from "ziggy-js";

export default function RegisterPageTiga({ journal }) {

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

    const currentStep = journal?.last_step ?? 0;

    const [paperFile, setPaperFile] = useState(null);
    const [reviewers, setReviewers] = useState(["", ""]);
    const [errors, setErrors] = useState({});

    const [searchResults, setSearchResults] = useState([]);
    const [dropdownIndex, setDropdownIndex] = useState(null);

    const handleAddReviewer = () => {
        setReviewers([...reviewers, ""]);
    };

    const handleReviewerChange = (index, value) => {
        const updated = [...reviewers];
        updated[index] = value;
        setReviewers(updated);
        setErrors((p) => ({ ...p, reviewers: null }));
    };

    const searchReviewer = async (index, value) => {
        handleReviewerChange(index, value);

        if (value.trim().length < 1) {
            setSearchResults([]);
            setDropdownIndex(null);
            return;
        }

        const res = await fetch(`/api/reviewers?keyword=${value}`);
        const data = await res.json();

        setSearchResults(data);
        setDropdownIndex(index);
    };

    const submit = () => {
        const newErrors = {};

        if (!paperFile) newErrors.paper = "File paper wajib diupload";
        if (reviewers.filter((r) => r.trim()).length === 0)
            newErrors.reviewers = "Minimal satu reviewer harus diisi";

        setErrors(newErrors);
        if (Object.keys(newErrors).length > 0) return;

        const formData = new FormData();
        formData.append("paper", paperFile);

        reviewers.forEach((r, i) => {
            formData.append(`reviewer_${i + 1}`, r);
        });

        router.post(
            route("registrasi.jurnal.step3.store", { journal: journal.id }),
            formData,
            { forceFormData: true }
        );
    };

    return (
        <AppLayout>
            <div className="pl-16 pr-10 pt-10 pb-20 w-full">

                <h1 className="text-3xl font-semibold text-center mb-12">
                    Pengajuan Dana Registrasi Jurnal
                </h1>

                {/* ======================== PROGRESS BAR FINAL ======================== */}
                <div className="flex justify-between items-center mb-12 px-6">
                    {steps.map((label, index) => {
                        const active = index < currentStep;

                        return (
                            <div key={index} className="flex flex-col items-center w-full relative">
                                <div
                                    className={`h-7 w-7 rounded-full flex items-center justify-center text-[11px] font-medium
                                        ${active ? "bg-black text-white" : "bg-gray-200 text-gray-500"}`}
                                >
                                    {index + 1}
                                </div>

                                {index < steps.length - 1 && (
                                    <div
                                        className={`absolute top-[14px] left-[60%] h-[3px] w-full 
                                            ${active ? "bg-black" : "bg-gray-300"}`}
                                    />
                                )}

                                <p className="text-[10px] mt-2 text-center w-full">{label}</p>
                            </div>
                        );
                    })}
                </div>

                <h2 className="text-xl font-semibold mb-6">Submit Paper</h2>

                <div className="space-y-8 w-[65%] pl-2">

                    {/* Upload Paper */}
                    <div>
                        <div className="grid grid-cols-4 gap-6 items-center">
                            <Label className="text-sm">Upload Paper</Label>
                            <Input
                                type="file"
                                className="col-span-3"
                                accept=".pdf,.doc,.docx"
                                onChange={(e) => {
                                    setPaperFile(e.target.files[0]);
                                    setErrors((p) => ({ ...p, paper: null }));
                                }}
                            />
                        </div>
                        {errors.paper && (
                            <p className="text-xs text-red-500 mt-1 ml-[25%]">
                                {errors.paper}
                            </p>
                        )}
                    </div>

                    {/* Reviewer Fields */}
                    {reviewers.map((reviewer, index) => (
                        <div key={index} className="grid grid-cols-4 gap-6 items-center">
                            <Label className="text-sm">Reviewer {index + 1}</Label>

                            <div className="col-span-3 relative">
                                <Input
                                    placeholder="Type to search..."
                                    value={reviewer}
                                    onChange={(e) => searchReviewer(index, e.target.value)}
                                />

                                {dropdownIndex === index && searchResults.length > 0 && (
                                    <div className="absolute w-full bg-white border rounded shadow z-30 max-h-40 overflow-auto">
                                        {searchResults.map((user) => (
                                            <div
                                                key={user.id}
                                                className="px-3 py-2 hover:bg-gray-100 cursor-pointer text-sm"
                                                onClick={() => {
                                                    handleReviewerChange(index, user.name);
                                                    setDropdownIndex(null);
                                                }}
                                            >
                                                <div className="font-medium">{user.name}</div>
                                                <div className="text-xs text-gray-500">
                                                    {user.email}
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                )}
                            </div>
                        </div>
                    ))}

                    {errors.reviewers && (
                        <p className="text-xs text-red-500 ml-[25%]">
                            {errors.reviewers}
                        </p>
                    )}

                    <div className="flex justify-end w-[65%]">
                        <Button
                            variant="outline"
                            size="sm"
                            className="flex items-center gap-2"
                            onClick={handleAddReviewer}
                        >
                            <Plus className="w-4 h-4" /> Add Reviewer
                        </Button>
                    </div>

                    <div className="flex justify-end w-[65%]">
                        <Button className="px-8" onClick={submit}>
                            Submit
                        </Button>
                    </div>

                </div>
            </div>
        </AppLayout>
    );
}

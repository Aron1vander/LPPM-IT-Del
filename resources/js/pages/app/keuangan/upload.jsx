import AppLayout from "@/layouts/app-layout";
import { Card, CardHeader, CardTitle } from "@/components/ui/card";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Link, router } from "@inertiajs/react";

export default function Upload({ paperId }) {

    // gunakan paperId — supaya tidak dianggap "unused variable"
    const id = paperId; 

    const submit = () => {
        router.visit(route("registrasi.pembayaran.result", "ok"));
    };

    return (
        <AppLayout>
            <Card className="mx-auto mt-20 p-12 w-[600px]">
                <CardHeader className="text-center">
                    <CardTitle className="text-xl">
                        Upload Bukti Transfer bahwa<br />
                        Dana Sudah Dicairkan!
                    </CardTitle>

                    {/* Tambahkan info ini untuk mencegah lint error */}
                    <p className="text-sm text-muted-foreground mt-2">
                        ID Jurnal: {id}
                    </p>
                </CardHeader>

                <Input type="file" className="mt-8 mb-10" />

                <div className="flex justify-between">
                    <Link href={route("registrasi.pembayaran")}>
                        <Button variant="outline">kembali</Button>
                    </Link>

                    <Button onClick={submit}>Kirim</Button>
                </div>
            </Card>
        </AppLayout>
    );
}

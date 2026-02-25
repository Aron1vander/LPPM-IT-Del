export default function DashboardDosen() {
    const dataDosen = [
        { nama: "Dr. Budi Santosa", nidn: "00123456", status: "Aktif" },
        { nama: "Dr. Sinta Dewi", nidn: "00198765", status: "Menunggu" },
        { nama: "Prof. Andi", nidn: "00012435", status: "Aktif" },
    ];

    return (
        <div className="space-y-4">
            <h1 className="text-xl font-bold">Dashboard Dosen</h1>

            <div className="rounded-lg border p-4 bg-white dark:bg-gray-900">
                <table className="w-full text-sm border border-gray-200">
                    <thead className="bg-gray-100 dark:bg-gray-800">
                        <tr>
                            <th className="p-2 border">Nama Dosen</th>
                            <th className="p-2 border">NIDN</th>
                            <th className="p-2 border">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        {dataDosen.map((d, index) => (
                            <tr key={index} className="hover:bg-gray-50 dark:hover:bg-gray-700">
                                <td className="p-2 border">{d.nama}</td>
                                <td className="p-2 border">{d.nidn}</td>
                                <td className="p-2 border">{d.status}</td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </div>
    );
}

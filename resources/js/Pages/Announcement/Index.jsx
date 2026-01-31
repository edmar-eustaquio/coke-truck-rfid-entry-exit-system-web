import Modal from "@/Components/Modal";
import usePagination from "@/Components/usePagination";
import MainLayout from "@/Layouts/MainLayout";
import axios from "axios";
import React, { useEffect, useState } from "react";

export default function Index({ LOCATIONS }) {
    const [announcements, setAnnouncements] = useState([]);
    const [search, setSearch] = useState("");
    const [showModal, setShowModal] = useState(false);
    const [showDeleteModal, setShowDeleteModal] = useState(false);
    const [id, setId] = useState(null);
    const [locationCode, setLocationCode] = useState(102);
    const [message, setMessage] = useState("");
    const [messageError, setMessageError] = useState(null);

    const { page, size, setTotalAndTotalPage, setPage, renderPagination } =
        usePagination({ className: "mt-4" });

    const refresh = () => {
        let params = {
            page_size: size,
            page: page + 1,
        };
        if (search) params["search"] = search;

        axios
            .get(route("announcement.all", params))
            .then((res) => {
                const { data, total, per_page } = res.data;

                setAnnouncements(data);
                setTotalAndTotalPage(total, per_page);
            })
            .catch((e) => {
                console.log(e);
            });
    };

    useEffect(refresh, [page, size]);

    const onSearchKeyUp = (e) => {
        if (e.key !== "Enter") return;

        if (page != 0) setPage(0);
        else refresh();
    };

    const onCancel = () => {
        setShowModal(false);
        setLocationCode("102");
        setMessage("");
        setMessageError(null);
        setId(null);
    };

    const onSave = async () => {
        const _message = message.trim();
        if (_message.length == 0) {
            setMessageError("Name is required.");
            return;
        }

        try {
            const location_name = LOCATIONS.find(
                (loc) => loc.code == locationCode,
            )?.name;

            if (id)
                await axios.put(route("announcement.update", id), {
                    location_code: locationCode,
                    location_name: location_name,
                    message: _message,
                });
            else
                await axios.post(route("announcement.create"), {
                    location_code: locationCode,
                    location_name: location_name,
                    message: _message,
                });
            onCancel();
            refresh();
        } catch (e) {
            console.log(e);
        }
    };

    const onEdit = (row) => {
        setLocationCode(row.location_code);
        setMessage(row.message);
        setId(row.id);
        setShowModal(true);
    };

    const onDelete = (id) => {
        setId(id);
        setShowDeleteModal(true);
    };

    const onCancelDelete = () => {
        setId(null);
        setShowDeleteModal(false);
    };

    const onDeleteConfirmed = () => {
        axios
            .delete(route("announcement.delete", id))
            .then(() => {
                refresh();
                onCancelDelete();
            })
            .catch((e) => {
                console.log(e);
            });
    };

    return (
        <MainLayout>
            <div className="p-4">
                <div className="text-[25px] mb-4">Announcements</div>

                <div className="flex justify-between gap-3 flex-wrap">
                    <input
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        onKeyUp={onSearchKeyUp}
                        placeholder="Search here"
                        className="flex-1 min-w-[120px] shadow-sm shadow-white/50 bg-[#1c1f22] rounded-md max-w-[500px]"
                    />
                    <button
                        onClick={() => setShowModal(true)}
                        className="px-4 py-1 bg-cyan-700 text-white hover:bg-cyan-600 rounded-md"
                    >
                        New
                    </button>
                </div>

                <div className="shadow-lg overflow-auto shadow-white/50 border rounded-lg mt-4 border-[#1c1f22]">
                    <table className="w-full min-w-[400px]">
                        <thead className="border-b border-dotted">
                            <tr>
                                <th>Location Name</th>
                                <th>Location Code</th>
                                <th>Message</th>
                                <th className="w-[120px]">Action</th>
                            </tr>
                        </thead>

                        <tbody>
                            {announcements.map((announcement) => (
                                <tr key={announcement.id}>
                                    <td>{announcement.location_name}</td>
                                    <td>{announcement.location_code}</td>
                                    <td>{announcement.message}</td>
                                    <td>
                                        <button
                                            onClick={() => onEdit(announcement)}
                                            className="px-4 ml-2 py-1 bg-lime-700 text-white hover:bg-lime-600 rounded-md"
                                        >
                                            <svg
                                                width="18"
                                                height="18"
                                                viewBox="0 0 24 24"
                                                fill="currentColor"
                                                xmlns="http://www.w3.org/2000/svg"
                                                aria-hidden="true"
                                            >
                                                <title>Edit</title>
                                                <path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04a1.003 1.003 0 0 0 0-1.42l-2.34-2.34a1.003 1.003 0 0 0-1.42 0l-1.83 1.83 3.75 3.75 1.84-1.82z" />
                                            </svg>
                                        </button>
                                        <button
                                            onClick={() =>
                                                onDelete(announcement.id)
                                            }
                                            className="px-4 py-1 ml-2 bg-red-700 text-white hover:bg-red-600 rounded-md"
                                        >
                                            <svg
                                                width="18"
                                                height="18"
                                                viewBox="0 0 20 20"
                                                fill="currentColor"
                                                xmlns="http://www.w3.org/2000/svg"
                                                aria-hidden="true"
                                            >
                                                <title>Delete</title>
                                                <path d="M6 8h1v8H6V8zm3 0h1v8H9V8zm3 0h1v8h-1V8zM4 5V4h3l1-1h4l1 1h3v1H4zm1 2h10l-1 11H6L5 7z" />
                                            </svg>
                                        </button>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>

                {renderPagination}

                <Modal show={showModal}>
                    <h1 className="text-[22px] font-semibold mb-4 ">
                        {id ? "Edit" : "New"} Announcement
                    </h1>

                    <label className="w-full">Location</label>
                    <select
                        type="text"
                        className="w-full rounded-md bg-[#1c1f22] mb-2"
                        disabled={id ? true : false}
                        value={locationCode}
                        onChange={(e) => setLocationCode(e.target.value)}
                    >
                        {LOCATIONS.map((loc) => (
                            <option key={loc.code} value={loc.code}>
                                {loc.name}
                            </option>
                        ))}
                    </select>

                    <label className="w-full">Message</label>
                    <input
                        type="text"
                        className="w-full rounded-md bg-[#1c1f22]"
                        value={message}
                        onChange={(e) => setMessage(e.target.value)}
                    />
                    {messageError && (
                        <p className="text-red-600">{messageError}</p>
                    )}

                    <div className="flex justify-end gap-2 mt-3">
                        <button
                            onClick={onCancel}
                            className="px-4 py-1 bg-yellow-700 text-white hover:bg-yellow-600 rounded-md"
                        >
                            Cancel
                        </button>
                        <button
                            onClick={onSave}
                            className="px-4 py-1 bg-teal-700 text-white hover:bg-teal-600 rounded-md"
                        >
                            Save
                        </button>
                    </div>
                </Modal>

                <Modal show={showDeleteModal}>
                    <h1 className="text-[22px] font-semibold mb-4">
                        Delete Confirmation
                    </h1>

                    <p className="">Are you sure you want to delete this?</p>

                    <div className="flex justify-end gap-2 mt-3">
                        <button
                            onClick={onCancelDelete}
                            className="px-4 py-1 bg-gray-700 text-white hover:bg-gray-600 rounded-md"
                        >
                            No
                        </button>
                        <button
                            onClick={onDeleteConfirmed}
                            className="px-4 py-1 bg-red-700 text-white hover:bg-red-600 rounded-md"
                        >
                            Yes
                        </button>
                    </div>
                </Modal>
            </div>
        </MainLayout>
    );
}

import { useEffect, useState } from "react";

import { SquareLock02Icon } from "@hugeicons/core-free-icons";
import { HugeiconsIcon } from "@hugeicons/react";
import { useHttp } from "@inertiajs/react";
import { Button, Card, cn } from "shanty-ui";

import DoorLocksController from "@/actions/App/Http/Controllers/DoorLocksController";
import { useDomoStore } from "@/features/domo/domo-store";
import type { DoorLock, LockStatus } from "@/types/projections";

// The lock is mechanical: give it time to turn before reporting a failure.
const LOCK_CONFIRMATION_TIMEOUT_MS = 15000;

const STATUS_DISPLAYS: Record<
	LockStatus,
	{ label: string; image: string; className: string }
> = {
	locked: {
		label: "Verrouillée",
		image: "/images/door_lock_locked.png",
		className: "text-current",
	},
	locking: {
		label: "Verrouillage…",
		image: "/images/door_lock_locking.png",
		className: "text-muted animate-pulse",
	},
	unlocked: {
		label: "Déverrouillée",
		image: "/images/door_lock_unlocked.png",
		className: "text-warning",
	},
	unlocking: {
		label: "Déverrouillage…",
		image: "/images/door_lock_unlocking.png",
		className: "text-muted animate-pulse",
	},
	open: {
		label: "Ouverte",
		image: "/images/door_lock_opened.png",
		className: "text-warning",
	},
	opening: {
		label: "Ouverture…",
		image: "/images/door_lock_opening.png",
		className: "text-muted animate-pulse",
	},
	jammed: {
		label: "Bloquée",
		image: "/images/door_lock_jammed.png",
		className: "text-destructive",
	},
	unknown: {
		label: "État inconnu",
		image: "/images/door_lock_unknown.png",
		className: "text-muted",
	},
};

const LOCKABLE_STATUSES: LockStatus[] = ["unlocked", "open", "jammed"];

function DoorCard() {
	const doorLocksMap = useDomoStore((state) => state.doorLocksMap);
	const doorLocks = Array.from(doorLocksMap.values());

	return (
		<Card>
			<Card.Header
				title={
					<>
						<img src="/images/door_small.png" alt="Door" className="h-6" /> Porte
						d'entrée
					</>
				}
			/>
			<Card.Body>
				{doorLocks.length === 0 ? (
					<div className="text-center text-muted">Aucune serrure</div>
				) : (
					<ul className="space-y-4">
						{doorLocks.map((doorLock) => (
							<li key={doorLock.id}>
								{/* A new status settles any pending request or error. */}
								<DoorLockItem key={doorLock.lock.status} doorLock={doorLock} />
							</li>
						))}
					</ul>
				)}
			</Card.Body>
		</Card>
	);
}

function DoorLockItem({ doorLock }: { doorLock: DoorLock }) {
	const { post } = useHttp();
	const [request, setRequest] = useState<"idle" | "pending" | "failed">("idle");

	const { id, status } = doorLock.lock;
	const isPending = request === "pending";
	const display = STATUS_DISPLAYS[isPending ? "locking" : status];

	useEffect(() => {
		if (!isPending) return;

		const timeoutId = setTimeout(
			() => setRequest("failed"),
			LOCK_CONFIRMATION_TIMEOUT_MS,
		);

		return () => clearTimeout(timeoutId);
	}, [isPending]);

	const handleLock = () => {
		const fail = () => setRequest("failed");

		setRequest("pending");
		// The displayed status only changes once Home Assistant confirms it.
		post(
			DoorLocksController.changeState.url(id, {
				query: { target_state: "locked" },
			}),
			{ onError: fail, onHttpException: fail, onNetworkError: fail },
		);
	};

	return (
		<div className="flex flex-col items-center gap-y-3">
			<div
				className={cn("flex flex-col items-center gap-y-1", display.className)}
				aria-live="polite"
			>
				<img src={display.image} alt="" className="size-14" />
				<span className="font-semibold">{display.label}</span>
			</div>

			{LOCKABLE_STATUSES.includes(status) && (
				<Button
					variant="light"
					className="w-full"
					size="sm"
					disabled={isPending || !doorLock.isRemotelyControllable}
					onClick={handleLock}
				>
					<HugeiconsIcon icon={SquareLock02Icon} />
					Verrouiller
				</Button>
			)}

			{!doorLock.isRemotelyControllable && (
				<p className="text-xs text-muted">Contrôle à distance désactivé</p>
			)}

			{request === "failed" && (
				<p role="alert" className="text-xs text-destructive">
					Le verrouillage n'a pas été confirmé
				</p>
			)}
		</div>
	);
}

export { DoorCard };

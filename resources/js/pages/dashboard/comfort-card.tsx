import { Fragment, useMemo, useState } from "react";

import Humidity from "@meteocons/svg/fill/humidity.svg";
import Thermometer from "@meteocons/svg/fill/thermometer.svg";
import { AnimatePresence, motion } from "motion/react";
import { Card, cn } from "shanty-ui";

import {
	Carousel,
	CarouselContent,
	CarouselDots,
	CarouselItem,
} from "@/components/embla-carousel";
import { Meteocon } from "@/components/meteocon";
import { RollingNumber } from "@/components/rolling-number";
import { useDomoStore } from "@/features/domo/domo-store";
import type { DomoRoom } from "@/types/models";
import type { ClimateSensor } from "@/types/projections";

type RoomViewModel = {
	room: DomoRoom;
	sensors: ClimateSensor[];
};

function ComfortCard({ className }: { className?: string }) {
	const climateSensorsMap = useDomoStore((state) => state.climateSensorsMap);
	const roomsMap = useDomoStore((state) => state.domoRoomsMap);
	const viewModels: RoomViewModel[] = useMemo(() => {
		return Array.from(roomsMap.values())
			.map((room) => {
				return {
					room,
					sensors: Array.from(climateSensorsMap.values()).filter(
						(sensor) => sensor.roomId === room.id,
					),
				};
			})
			.filter((vm) => vm.sensors.length > 0)
			.sort((a, b) => a.room.name.localeCompare(b.room.name));
	}, [climateSensorsMap, roomsMap]);

	const [visibleViewModel, setVisibleViewModel] = useState<RoomViewModel | null>(
		null,
	);

	const displayedViewModel = visibleViewModel ?? viewModels[0];

	return (
		<Card className={className}>
			<Card.Header
				title={
					<div className="flex w-full justify-between gap-4 items-center">
						<div className="flex items-center gap-2">
							<img src="/images/comfort_small.png" alt="Confort" /> Confort
						</div>

						<div className="grid justify-items-end text-shadow-none text-foreground font-normal">
							<AnimatePresence initial={false}>
								{displayedViewModel && (
									<motion.div
										key={displayedViewModel.room.id}
										className="col-start-1 row-start-1"
										initial={{ opacity: 0, y: 8 }}
										animate={{ opacity: 1, y: 0 }}
										exit={{ opacity: 0, y: -8 }}
										transition={{ duration: 0.3, ease: "easeOut" }}
									>
										{displayedViewModel.room.name}
									</motion.div>
								)}
							</AnimatePresence>
						</div>
					</div>
				}
			/>
			<Card.Body className="px-0!">
				<Carousel
					opts={{
						loop: true,
					}}
					autoplay
					onSlideChange={(slideIndex) => {
						setVisibleViewModel(viewModels[slideIndex] ?? viewModels[0]);
					}}
				>
					<CarouselContent>
						{viewModels.map((vm) => (
							<CarouselItem key={vm.room.id}>
								<RoomItem vm={vm} />
							</CarouselItem>
						))}
					</CarouselContent>
					<div className="mt-8">
						<CarouselDots />
					</div>
				</Carousel>
			</Card.Body>
		</Card>
	);
}

function RoomItem({ vm }: { vm: RoomViewModel }) {
	return (
		<div className="@container space-y-2">
			<div>
				{vm.sensors.map((sensor) => (
					<Fragment key={sensor.id}>
						<div className="flex items-center min-h-12">
							{sensor.thermometer && (
								<div className="flex items-center justify-center gap-x-1 flex-1">
									<Meteocon src={Thermometer} alt="Thermometer" className="size-8" />
									<span
										className={cn("text-metric text-2xl @md:text-2xl font-semibold", {
											"text-temperature-excessive": +(sensor.thermometer.value ?? 0) >= 26,
											"text-temperature-low": +(sensor.thermometer.value ?? 0) <= 17,
										})}
									>
										<RollingNumber
											number={+(sensor.thermometer.value ?? 0)}
											formatter={(value) => value.toFixed(1).toString()}
										/>
									</span>
									<span className="text-muted">
										&nbsp;{sensor.thermometer.unit as string}
									</span>
								</div>
							)}
						</div>
						{(sensor.barometer || sensor.hygrometer) && (
							<div className="flex justify-around items-center ">
								{sensor.hygrometer && (
									<div className="flex items-center justify-center text-sm">
										<Meteocon src={Humidity} alt="Humidity" className="size-4" />
										<span className="text-metric text-sm @md:text-lg font-semibold">
											<RollingNumber
												number={+(sensor.hygrometer.value ?? 0)}
												formatter={(value) => value.toFixed(1).toString()}
											/>
										</span>
										<span className="text-muted">
											&nbsp;{sensor.hygrometer.unit as string}
										</span>
									</div>
								)}
								{sensor.barometer && (
									<div className="flex justify-center items-baseline">
										<span className="text-metric text-sm @md:text-lg font-semibold">
											<RollingNumber
												number={+(sensor.barometer.value ?? 0)}
												formatter={(value) => value.toFixed(0).toString()}
											/>
										</span>
										<span className="text-muted text-xs @md:text-sm">
											&nbsp;{sensor.barometer.unit as string}
										</span>
									</div>
								)}
							</div>
						)}
					</Fragment>
				))}
			</div>
		</div>
	);
}

export { ComfortCard };

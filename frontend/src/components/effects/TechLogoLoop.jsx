'use client';

import { useMemo } from 'react';
import LogoLoop from './LogoLoop.jsx';
import { HERO_TECH_PILLS } from '@/components/icons/techBrandData';

export default function TechLogoLoop({
  logoHeight = 14,
  gap = 12,
  labels = 'none',
  className = 'tech-logoloop',
  ...loopProps
}) {
  const techLogos = useMemo(
    () =>
      HERO_TECH_PILLS.map(pill => ({
        key: pill.id,
        title: pill.label,
        ariaLabel: pill.label,
        hoverColor: pill.hoverColor,
        node: <span className="tech-loop-pill-text">{pill.label}</span>,
      })),
    []
  );

  return (
    <LogoLoop
      logos={techLogos}
      logoHeight={logoHeight}
      gap={gap}
      labels={labels}
      className={className}
      {...loopProps}
    />
  );
}

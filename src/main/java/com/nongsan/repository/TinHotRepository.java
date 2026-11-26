package com.nongsan.repository;

import com.nongsan.entity.TinHot;
import org.springframework.data.jpa.repository.JpaRepository;
import org.springframework.stereotype.Repository;

@Repository
public interface TinHotRepository extends JpaRepository<TinHot, Integer> {
}

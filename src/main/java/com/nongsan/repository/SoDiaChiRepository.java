package com.nongsan.repository;

import com.nongsan.entity.SoDiaChi;
import org.springframework.data.jpa.repository.JpaRepository;
import org.springframework.stereotype.Repository;

import java.util.List;

@Repository
public interface SoDiaChiRepository extends JpaRepository<SoDiaChi, Integer> {
    List<SoDiaChi> findByMaND(Integer maND);
}
